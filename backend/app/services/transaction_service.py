from datetime import date
from decimal import Decimal

from sqlalchemy import case, func, or_, select
from sqlalchemy.orm import Session

from app.models import Business, Category, InventoryMovement, Product, Transaction, TransactionItem, User
from app.schemas.transaction import TransactionIn
from app.services.inventory_service import fmt_qty, get_product, record_movement
from app.utils.formatting import num, q2
from app.utils.response import AppError, not_found


def tx_to_dict(tx: Transaction) -> dict:
    return {
        "id": tx.id, "type": tx.type, "transaction_date": tx.transaction_date.isoformat(),
        "description": tx.description, "amount": num(tx.amount),
        "category": {"id": tx.category_id, "name": tx.category.name if tx.category else None},
        "payment_method": tx.payment_method, "notes": tx.notes,
        "items": [
            {"id": i.id, "product_id": i.product_id, "product_name": i.product_name,
             "quantity": num(i.quantity), "unit_price": num(i.unit_price), "subtotal": num(i.subtotal)}
            for i in tx.items
        ],
    }


def get_transaction(db: Session, business_id: int, tx_id: int) -> Transaction:
    tx = db.scalars(select(Transaction).where(Transaction.id == tx_id, Transaction.business_id == business_id)).first()
    if not tx:
        raise not_found("Transaksi")
    return tx


def _check_category(db: Session, business_id: int, data: TransactionIn) -> Category:
    cat = db.scalars(select(Category).where(Category.id == data.category_id, Category.business_id == business_id)).first()
    if not cat:
        raise AppError(422, "validation_error", "Kategori tidak ditemukan.",
                       [{"field": "category_id", "message": "Pilih kategori transaksi."}])
    if cat.type != data.type:
        raise AppError(422, "validation_error", "Kategori tidak sesuai dengan jenis transaksi.",
                       [{"field": "category_id", "message": "Kategori tidak sesuai dengan jenis transaksi."}])
    return cat


def _revert_movements(db: Session, business_id: int, tx_id: int) -> None:
    """Kembalikan stok akibat transaksi ini, lalu hapus catatan riwayatnya."""
    movements = db.scalars(
        select(InventoryMovement).where(InventoryMovement.transaction_id == tx_id, InventoryMovement.business_id == business_id)
    ).all()
    for m in movements:
        product = get_product(db, business_id, m.product_id, lock=True)
        if m.movement_type == "out":
            product.stock = Decimal(product.stock) + Decimal(m.quantity)
        elif m.movement_type == "in":
            new_stock = Decimal(product.stock) - Decimal(m.quantity)
            if new_stock < 0:
                raise AppError(
                    409, "stock_in_use",
                    f"Stok {product.name} dari transaksi ini sudah terpakai ({fmt_qty(product.stock)} {product.unit} tersisa), "
                    "sehingga transaksi tidak dapat diubah atau dihapus.",
                )
            product.stock = new_stock
        db.delete(m)
    db.flush()


def _apply_items(db: Session, business: Business, user: User, tx: Transaction, data: TransactionIn) -> Decimal:
    """Buat item transaksi dan gerakan stok. Mengembalikan total item."""
    total = Decimal("0")
    tx.items.clear()
    for item in data.items:
        product = None
        name = (item.product_name or "").strip()
        if item.product_id:
            product = get_product(db, business.id, item.product_id, lock=True)
            name = product.name
        price = item.unit_price
        if price == 0 and product is not None:
            price = product.sell_price if data.type == "income" else product.cost_price
        subtotal = q2(Decimal(item.quantity) * Decimal(price))
        if subtotal >= Decimal("9999999999999"):
            raise AppError(422, "validation_error", "Nilai produk terlalu besar.",
                           [{"field": "items", "message": "Nilai produk terlalu besar."}])
        total += subtotal
        tx.items.append(TransactionItem(
            product_id=product.id if product else None, product_name=name,
            quantity=item.quantity, unit_price=price, subtotal=subtotal,
        ))
        if product is not None:
            db.flush()
            record_movement(
                db, product, user.id, "out" if data.type == "income" else "in", item.quantity,
                reason="sale" if data.type == "income" else "purchase",
                notes=data.description[:255], transaction_id=tx.id,
            )
    return total


def _resolve_amount(data: TransactionIn, items_total: Decimal) -> Decimal:
    amount = data.amount if data.amount is not None else items_total
    if amount is None or amount <= 0:
        raise AppError(422, "validation_error", "Masukkan jumlah di atas Rp0.",
                       [{"field": "amount", "message": "Masukkan jumlah di atas Rp0."}])
    return q2(amount)


def create_transaction(db: Session, business: Business, user: User, data: TransactionIn) -> Transaction:
    _check_category(db, business.id, data)
    tx = Transaction(
        business_id=business.id, category_id=data.category_id, type=data.type,
        transaction_date=data.transaction_date, description=data.description, amount=Decimal("0.01"),
        payment_method=data.payment_method, notes=data.notes, created_by=user.id,
    )
    db.add(tx)
    db.flush()
    items_total = _apply_items(db, business, user, tx, data)
    tx.amount = _resolve_amount(data, items_total)
    db.commit()
    db.refresh(tx)
    return tx


def update_transaction(db: Session, business: Business, user: User, tx_id: int, data: TransactionIn) -> Transaction:
    tx = get_transaction(db, business.id, tx_id)
    _check_category(db, business.id, data)
    _revert_movements(db, business.id, tx.id)
    tx.category_id, tx.type = data.category_id, data.type
    tx.transaction_date, tx.description = data.transaction_date, data.description
    tx.payment_method, tx.notes = data.payment_method, data.notes
    items_total = _apply_items(db, business, user, tx, data)
    tx.amount = _resolve_amount(data, items_total)
    db.commit()
    db.refresh(tx)
    return tx


def delete_transaction(db: Session, business: Business, tx_id: int) -> None:
    tx = get_transaction(db, business.id, tx_id)
    _revert_movements(db, business.id, tx.id)
    db.delete(tx)
    db.commit()


def list_transactions(
    db: Session, business_id: int, q: str | None, tx_type: str | None, start: date | None, end: date | None,
    category_id: int | None, payment_method: str | None, page: int, page_size: int,
):
    conds = [Transaction.business_id == business_id]
    if tx_type in ("income", "expense"):
        conds.append(Transaction.type == tx_type)
    if start:
        conds.append(Transaction.transaction_date >= start)
    if end:
        conds.append(Transaction.transaction_date <= end)
    if category_id:
        conds.append(Transaction.category_id == category_id)
    if payment_method:
        conds.append(Transaction.payment_method == payment_method)
    if q:
        q = q.strip()[:100]
        conds.append(or_(Transaction.description.contains(q, autoescape=True), Transaction.notes.contains(q, autoescape=True)))

    totals = db.execute(
        select(
            func.coalesce(func.sum(case((Transaction.type == "income", Transaction.amount), else_=0)), 0),
            func.coalesce(func.sum(case((Transaction.type == "expense", Transaction.amount), else_=0)), 0),
            func.count(Transaction.id),
        ).where(*conds)
    ).one()
    total_count = totals[2]
    rows = db.scalars(
        select(Transaction).where(*conds)
        .order_by(Transaction.transaction_date.desc(), Transaction.id.desc())
        .limit(page_size).offset((page - 1) * page_size)
    ).unique().all()
    return rows, {"income": num(totals[0]), "expense": num(totals[1]), "count": total_count}, total_count


DEFAULT_CATEGORIES = {
    "income": ["Penjualan", "Pesanan khusus", "Pendapatan lain"],
    "expense": ["Bahan baku", "Operasional", "Gaji", "Pemasaran", "Pengeluaran lain"],
}


def create_default_categories(db: Session, business_id: int) -> None:
    for tx_type, names in DEFAULT_CATEGORIES.items():
        for name in names:
            db.add(Category(business_id=business_id, name=name, type=tx_type))
