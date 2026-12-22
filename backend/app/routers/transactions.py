from datetime import date
from math import ceil
from typing import Literal

from fastapi import APIRouter, Depends, Query
from sqlalchemy.orm import Session

from app.database import get_db
from app.middleware.auth import get_current_business, get_current_user
from app.models import Business, User
from app.schemas.transaction import PaymentMethod, TransactionIn
from app.services import transaction_service as svc
from app.utils.response import ok

router = APIRouter(prefix="/api/transactions", tags=["Transaksi"])


@router.get("")
def list_transactions(
    q: str | None = None,
    type: Literal["income", "expense"] | None = None,
    start: date | None = None,
    end: date | None = None,
    category_id: int | None = None,
    payment_method: PaymentMethod | None = None,
    page: int = Query(1, ge=1),
    page_size: int = Query(20, ge=1, le=100),
    business: Business = Depends(get_current_business),
    db: Session = Depends(get_db),
):
    rows, totals, count = svc.list_transactions(db, business.id, q, type, start, end, category_id, payment_method, page, page_size)
    meta = {"page": page, "page_size": page_size, "total": count, "total_pages": max(1, ceil(count / page_size)), "totals": totals}
    return ok([svc.tx_to_dict(t) for t in rows], meta=meta)


@router.get("/{tx_id}")
def get_transaction(tx_id: int, business: Business = Depends(get_current_business), db: Session = Depends(get_db)):
    return ok(svc.tx_to_dict(svc.get_transaction(db, business.id, tx_id)))


@router.post("", status_code=201)
def create_transaction(data: TransactionIn, user: User = Depends(get_current_user),
                       business: Business = Depends(get_current_business), db: Session = Depends(get_db)):
    return ok(svc.tx_to_dict(svc.create_transaction(db, business, user, data)), "Transaksi disimpan.")


@router.put("/{tx_id}")
def update_transaction(tx_id: int, data: TransactionIn, user: User = Depends(get_current_user),
                       business: Business = Depends(get_current_business), db: Session = Depends(get_db)):
    return ok(svc.tx_to_dict(svc.update_transaction(db, business, user, tx_id, data)), "Transaksi diperbarui.")


@router.delete("/{tx_id}")
def delete_transaction(tx_id: int, business: Business = Depends(get_current_business), db: Session = Depends(get_db)):
    svc.delete_transaction(db, business, tx_id)
    return ok(message="Transaksi dihapus.")
