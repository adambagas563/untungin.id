import re
from datetime import date

from fastapi import APIRouter, Depends, Query
from sqlalchemy import select
from sqlalchemy.orm import Session

from app.database import get_db
from app.middleware.auth import get_current_business
from app.models import Business, Product
from app.services import ai_service
from app.services import report_service as rs
from app.services.inventory_service import product_to_dict, stock_status
from app.services.transaction_service import list_transactions, tx_to_dict
from app.utils.response import AppError, ok

router = APIRouter(prefix="/api/dashboard", tags=["Dashboard"])


@router.get("")
def dashboard(month: str | None = Query(None, description="YYYY-MM"),
              business: Business = Depends(get_current_business), db: Session = Depends(get_db)):
    today = date.today()
    ref = today
    if month:
        m = re.fullmatch(r"(\d{4})-(\d{2})", month)
        if not m or not (1 <= int(m.group(2)) <= 12):
            raise AppError(422, "validation_error", "Format bulan harus YYYY-MM.", [{"field": "month", "message": "Format bulan harus YYYY-MM."}])
        ref = date(int(m.group(1)), int(m.group(2)), 1)
    p = rs.resolve_period("bulanan", ref)
    summary = rs.summary_with_change(db, business.id, p)
    trend = rs.daily_series(db, business.id, p.start, min(p.end, today) if (p.start <= today <= p.end) else p.end)
    recent_rows, _t, _c = list_transactions(db, business.id, None, None, None, None, None, None, 1, 5)

    products = db.scalars(select(Product).where(Product.business_id == business.id)).all()
    low = [product_to_dict(x) for x in products if stock_status(x.stock, x.min_stock) != "aman"]
    low.sort(key=lambda x: (0 if x["status"] == "habis" else 1, x["stock"]))

    facts = ai_service.collect_facts(db, business, today)
    recs = ai_service.build_recommendations(facts)
    return ok({
        "period": {"month": f"{p.start.year}-{p.start.month:02d}", "label": p.label, "range_label": p.range_label,
                   "start": p.start.isoformat(), "end": p.end.isoformat()},
        "summary": summary, "trend": trend,
        "recent_transactions": [tx_to_dict(t) for t in recent_rows],
        "low_stock": low[:5], "low_stock_total": len(low),
        "top_products": rs.product_performance(db, business.id, p.start, p.end, limit=5),
        "suggestion": recs[0] if recs else None,
        "business": {"name": business.name, "plan": business.plan, "is_demo": bool(business.is_demo)},
    })
