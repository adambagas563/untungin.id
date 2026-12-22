from fastapi import APIRouter, Depends, Request
from sqlalchemy import select
from sqlalchemy.orm import Session

from app.database import get_db
from app.middleware.auth import get_current_business
from app.models import AIRecommendation, Business
from app.services import ai_service
from app.utils.rate_limit import check_rate_limit
from app.utils.response import AppError, ok

router = APIRouter(prefix="/api/ai", tags=["Saran AI"])


@router.post("/analyze")
def analyze(request: Request, business: Business = Depends(get_current_business), db: Session = Depends(get_db)):
    check_rate_limit(f"ai:{business.id}", 12, 600)  # melindungi biaya pemanggilan API AI
    return ok(ai_service.analyze(db, business), "Analisis selesai.")


@router.get("/recommendations")
def recommendations(business: Business = Depends(get_current_business), db: Session = Depends(get_db)):
    return ok(ai_service.load_saved(db, business))


@router.patch("/recommendations/{rec_id}/dismiss")
def dismiss_recommendation(rec_id: int, business: Business = Depends(get_current_business),
                            db: Session = Depends(get_db)):
    rec = db.scalar(
        select(AIRecommendation).where(
            AIRecommendation.id == rec_id,
            AIRecommendation.business_id == business.id,
        )
    )
    if not rec:
        raise AppError(404, "not_found", "Rekomendasi tidak ditemukan.")
    rec.is_dismissed = True
    db.commit()
    return ok(message="Rekomendasi disembunyikan.")
