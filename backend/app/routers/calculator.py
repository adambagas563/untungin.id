from fastapi import APIRouter, Depends, Query
from sqlalchemy import select
from sqlalchemy.orm import Session

from app.database import get_db
from app.middleware.auth import get_current_business
from app.models import Business, SavedCalculation
from app.schemas.calculator import CalculatorIn
from app.services import calculator_service as svc
from app.utils.response import not_found, ok

router = APIRouter(prefix="/api/profit-calculator", tags=["Hitung Laba"])


@router.post("")
def calculate(data: CalculatorIn, business: Business = Depends(get_current_business), db: Session = Depends(get_db)):
    result = svc.calculate(data)
    if data.save:
        row = svc.save_calculation(db, business, data, result)
        result["saved_id"] = row.id
        return ok(result, "Hasil perhitungan disimpan.")
    return ok(result)


@router.get("/history")
def history(limit: int = Query(20, ge=1, le=100), business: Business = Depends(get_current_business), db: Session = Depends(get_db)):
    rows = db.scalars(select(SavedCalculation).where(SavedCalculation.business_id == business.id)
                      .order_by(SavedCalculation.created_at.desc(), SavedCalculation.id.desc()).limit(limit)).all()
    return ok([svc.calc_to_dict(r) for r in rows])


@router.get("/{calc_id}")
def get_one(calc_id: int, business: Business = Depends(get_current_business), db: Session = Depends(get_db)):
    row = db.scalars(select(SavedCalculation).where(SavedCalculation.id == calc_id, SavedCalculation.business_id == business.id)).first()
    if not row:
        raise not_found("Perhitungan")
    return ok(svc.calc_to_dict(row))


@router.delete("/{calc_id}")
def delete_one(calc_id: int, business: Business = Depends(get_current_business), db: Session = Depends(get_db)):
    row = db.scalars(select(SavedCalculation).where(SavedCalculation.id == calc_id, SavedCalculation.business_id == business.id)).first()
    if not row:
        raise not_found("Perhitungan")
    db.delete(row)
    db.commit()
    return ok(message="Perhitungan dihapus.")
