from decimal import Decimal

from sqlalchemy import select
from sqlalchemy.orm import Session

from app.models import InventoryMovement, Product
from app.utils.formatting import num
from app.utils.response import AppError, not_found


def fmt_qty(value) -> str:
    d = Decimal(value)
    s = format(d.normalize(), "f")
    return s


def stock_status(stock, min_stock) -> str:
    stock, min_stock = Decimal(stock), Decimal(min_stock)
    if stock <= 0:
        return "habis"
    if stock < min_stock:
        return "menipis"
    return "aman"


STATUS_LABEL = {"habis": "Habis", "menipis": "Stok menipis", "aman": "Aman"}


def product_to_dict(p: Product) -> dict:
    status = stock_status(p.stock, p.min_stock)
    return {
        "id": p.id, "sku": p.sku, "name": p.name, "product_category": p.product_category,
        "unit": p.unit, "stock": num(p.stock), "min_stock": num(p.min_stock),
        "cost_price": num(p.cost_price), "sell_price": num(p.sell_price), "notes": p.notes,
        "is_active": bool(p.is_active),
        "status": status, "status_label": STATUS_LABEL[status],
        "created_at": p.created_at.isoformat() if p.created_at else None,
    }


def movement_to_dict(m: InventoryMovement, product_name: str | None = None, unit: str | None = None) -> dict:
    return {
        "id": m.id, "product_id": m.product_id, "product_name": product_name, "unit": unit,
        "transaction_id": m.transaction_id, "movement_type": m.movement_type,
        "quantity": num(m.quantity), "stock_before": num(m.stock_before), "stock_after": num(m.stock_after),
        "reason": m.reason, "notes": m.notes, "created_at": m.created_at.isoformat() if m.created_at else None,
    }


def get_product(db: Session, business_id: int, product_id: int, lock: bool = False) -> Product:
    stmt = select(Product).where(Product.id == product_id, Product.business_id == business_id)
    if lock:
        stmt = stmt.with_for_update()
    product = db.scalars(stmt).first()
    if not product:
        raise not_found("Barang")
    return product


def record_movement(
    db: Session, product: Product, user_id: int | None, movement_type: str, quantity: Decimal,
    reason: str = "manual", notes: str | None = None, transaction_id: int | None = None,
) -> InventoryMovement:
    """Ubah stok produk dan catat riwayatnya. Stok tidak boleh negatif."""
    before = Decimal(product.stock)
    quantity = Decimal(quantity)
    if movement_type == "in":
        after, magnitude = before + quantity, quantity
    elif movement_type == "out":
        after, magnitude = before - quantity, quantity
        if after < 0:
            raise AppError(
                422, "insufficient_stock",
                f"Stok {product.name} tidak cukup (tersisa {fmt_qty(before)} {product.unit}).",
                [{"field": "items", "message": f"Stok {product.name} tidak cukup."}],
            )
    else:  # adjustment: quantity = stok sebenarnya
        after, magnitude = quantity, abs(quantity - before)
    product.stock = after
    movement = InventoryMovement(
        business_id=product.business_id, product_id=product.id, transaction_id=transaction_id,
        movement_type=movement_type, quantity=magnitude, stock_before=before, stock_after=after,
        reason=reason, notes=notes, created_by=user_id,
    )
    db.add(movement)
    return movement
