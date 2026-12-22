from typing import Literal

from fastapi import APIRouter, Depends
from pydantic import BaseModel, Field
from sqlalchemy import select
from sqlalchemy.exc import IntegrityError
from sqlalchemy.orm import Session

from app.database import get_db
from app.middleware.auth import get_current_business
from app.models import Business, Category
from app.utils.response import AppError, ok

router = APIRouter(prefix="/api/categories", tags=["Kategori"])


class CategoryIn(BaseModel):
    name: str = Field(min_length=1, max_length=80)
    type: Literal["income", "expense"]


def _get_category(db: Session, business_id: int, category_id: int) -> Category:
    cat = db.scalar(select(Category).where(Category.id == category_id, Category.business_id == business_id))
    if not cat:
        raise AppError(404, "not_found", "Kategori tidak ditemukan.")
    return cat


@router.get("")
def list_categories(type: Literal["income", "expense"] | None = None,
                    business: Business = Depends(get_current_business), db: Session = Depends(get_db)):
    stmt = select(Category).where(Category.business_id == business.id).order_by(Category.type, Category.name)
    if type:
        stmt = stmt.where(Category.type == type)
    return ok([{"id": c.id, "name": c.name, "type": c.type} for c in db.scalars(stmt).all()])


@router.post("", status_code=201)
def create_category(data: CategoryIn, business: Business = Depends(get_current_business), db: Session = Depends(get_db)):
    name = " ".join(data.name.split())
    cat = Category(business_id=business.id, name=name, type=data.type)
    db.add(cat)
    try:
        db.commit()
    except IntegrityError:
        db.rollback()
        raise AppError(409, "duplicate", "Kategori dengan nama itu sudah ada.")
    return ok({"id": cat.id, "name": cat.name, "type": cat.type}, "Kategori ditambahkan.")


@router.put("/{category_id}")
def update_category(category_id: int, data: CategoryIn,
                    business: Business = Depends(get_current_business), db: Session = Depends(get_db)):
    cat = _get_category(db, business.id, category_id)
    name = " ".join(data.name.split())
    cat.name = name
    cat.type = data.type
    try:
        db.commit()
    except IntegrityError:
        db.rollback()
        raise AppError(409, "duplicate", "Kategori dengan nama itu sudah ada.")
    return ok({"id": cat.id, "name": cat.name, "type": cat.type}, "Kategori diperbarui.")


@router.delete("/{category_id}")
def delete_category(category_id: int,
                    business: Business = Depends(get_current_business), db: Session = Depends(get_db)):
    cat = _get_category(db, business.id, category_id)
    try:
        db.delete(cat)
        db.commit()
    except IntegrityError:
        db.rollback()
        raise AppError(409, "in_use",
                       "Kategori masih dipakai oleh transaksi dan tidak bisa dihapus. "
                       "Pindahkan atau hapus transaksi terkait terlebih dahulu.")
    return ok(message="Kategori dihapus.")
