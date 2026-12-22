from math import ceil
from typing import Literal

from fastapi import APIRouter, Depends, Query
from sqlalchemy import func, select
from sqlalchemy.exc import IntegrityError
from sqlalchemy.orm import Session

from app.database import get_db
from app.middleware.auth import get_current_business, get_current_user
from app.models import Business, InventoryMovement, Product, User
from app.schemas.product import UNITS, ProductCreate, ProductUpdate, StockMovementIn
from app.services.inventory_service import (
    get_product, movement_to_dict, product_to_dict, record_movement, stock_status,
)
from app.utils.response import AppError, ok

router = APIRouter(prefix="/api/products", tags=["Inventaris"])
inventory_router = APIRouter(prefix="/api/inventory", tags=["Inventaris"])


def _status_counts(db: Session, business_id: int) -> dict:
    rows = db.execute(select(Product.stock, Product.min_stock).where(
        Product.business_id == business_id, Product.is_active.is_(True)
    )).all()
    counts = {"total": len(rows), "menipis": 0, "habis": 0, "aman": 0}
    for stock, min_stock in rows:
        counts[stock_status(stock, min_stock)] += 1
    return counts


@router.get("/units")
def units():
    return ok(UNITS)


@router.get("")
def list_products(
    q: str | None = None,
    status: Literal["aman", "menipis", "habis"] | None = None,
    page: int = Query(1, ge=1),
    page_size: int = Query(100, ge=1, le=200),
    business: Business = Depends(get_current_business),
    db: Session = Depends(get_db),
):
    stmt = select(Product).where(Product.business_id == business.id, Product.is_active.is_(True))
    if q:
        q = q.strip()[:100]
        stmt = stmt.where(Product.name.contains(q, autoescape=True) | Product.sku.contains(q, autoescape=True))
    if status == "habis":
        stmt = stmt.where(Product.stock <= 0)
    elif status == "menipis":
        stmt = stmt.where(Product.stock > 0, Product.stock < Product.min_stock)
    elif status == "aman":
        stmt = stmt.where(Product.stock >= Product.min_stock, Product.stock > 0)
    total = db.scalar(select(func.count()).select_from(stmt.subquery())) or 0
    rows = db.scalars(stmt.order_by(Product.name).limit(page_size).offset((page - 1) * page_size)).all()
    meta = {"page": page, "page_size": page_size, "total": total, "total_pages": max(1, ceil(total / page_size)),
            "counts": _status_counts(db, business.id)}
    return ok([product_to_dict(p) for p in rows], meta=meta)


@router.post("", status_code=201)
def create_product(data: ProductCreate, user: User = Depends(get_current_user),
                   business: Business = Depends(get_current_business), db: Session = Depends(get_db)):
    values = data.model_dump(exclude={"stock"})
    product = Product(business_id=business.id, stock=0, **values)
    db.add(product)
    try:
        db.flush()
    except IntegrityError:
        db.rollback()
        raise AppError(409, "duplicate_sku", "Kode barang (SKU) sudah dipakai.",
                       [{"field": "sku", "message": "Kode barang sudah dipakai."}])
    if data.stock > 0:
        record_movement(db, product, user.id, "in", data.stock, reason="initial", notes="Stok awal")
    db.commit()
    return ok(product_to_dict(product), "Barang disimpan.")


@router.get("/{product_id}")
def get_one(product_id: int, business: Business = Depends(get_current_business), db: Session = Depends(get_db)):
    product = get_product(db, business.id, product_id)
    movements = db.scalars(
        select(InventoryMovement).where(InventoryMovement.product_id == product.id, InventoryMovement.business_id == business.id)
        .order_by(InventoryMovement.created_at.desc(), InventoryMovement.id.desc()).limit(30)
    ).all()
    data = product_to_dict(product)
    data["movements"] = [movement_to_dict(m, product.name, product.unit) for m in movements]
    return ok(data)


@router.put("/{product_id}")
def update_product(product_id: int, data: ProductUpdate, business: Business = Depends(get_current_business),
                   db: Session = Depends(get_db)):
    product = get_product(db, business.id, product_id)
    for key, value in data.model_dump().items():
        setattr(product, key, value)
    try:
        db.commit()
    except IntegrityError:
        db.rollback()
        raise AppError(409, "duplicate_sku", "Kode barang (SKU) sudah dipakai.",
                       [{"field": "sku", "message": "Kode barang sudah dipakai."}])
    return ok(product_to_dict(product), "Barang diperbarui.")


@router.delete("/{product_id}")
def delete_product(product_id: int, business: Business = Depends(get_current_business), db: Session = Depends(get_db)):
    product = get_product(db, business.id, product_id)
    db.delete(product)  # riwayat transaksi tetap tersimpan lewat nama produk pada item
    db.commit()
    return ok(message="Barang dihapus.")


@router.post("/{product_id}/movements", status_code=201)
def add_movement(product_id: int, data: StockMovementIn, user: User = Depends(get_current_user),
                 business: Business = Depends(get_current_business), db: Session = Depends(get_db)):
    product = get_product(db, business.id, product_id, lock=True)
    if data.movement_type != "adjustment" and data.quantity <= 0:
        raise AppError(422, "validation_error", "Jumlah harus lebih dari 0.",
                       [{"field": "quantity", "message": "Jumlah harus lebih dari 0."}])
    reason = "adjustment" if data.movement_type == "adjustment" else "manual"
    movement = record_movement(db, product, user.id, data.movement_type, data.quantity, reason=reason, notes=data.notes)
    db.commit()
    return ok({"product": product_to_dict(product), "movement": movement_to_dict(movement, product.name, product.unit)},
              "Stok diperbarui.")


@inventory_router.get("/movements")
def recent_movements(limit: int = Query(15, ge=1, le=100), business: Business = Depends(get_current_business),
                     db: Session = Depends(get_db)):
    rows = db.execute(
        select(InventoryMovement, Product.name, Product.unit)
        .join(Product, Product.id == InventoryMovement.product_id)
        .where(InventoryMovement.business_id == business.id)
        .order_by(InventoryMovement.created_at.desc(), InventoryMovement.id.desc()).limit(limit)
    ).all()
    return ok([movement_to_dict(m, name, unit) for m, name, unit in rows])
