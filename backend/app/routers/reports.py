from datetime import date
from typing import Literal

from fastapi import APIRouter, Depends, Query
from fastapi.responses import Response
from sqlalchemy.orm import Session

from app.database import get_db
from app.middleware.auth import get_current_business
from app.models import Business
from app.services import export_service
from app.services import report_service as rs
from app.utils.response import ok

router = APIRouter(prefix="/api/reports", tags=["Laporan"])

Period = Literal["harian", "mingguan", "bulanan", "tahunan", "kustom"]


def _period(period: str, ref: date | None, start: date | None, end: date | None) -> rs.Period:
    return rs.resolve_period(period, ref or date.today(), start, end)


@router.get("")
def report(period: Period = "bulanan", ref: date | None = None, start: date | None = None, end: date | None = None,
           business: Business = Depends(get_current_business), db: Session = Depends(get_db)):
    return ok(rs.full_report(db, business.id, _period(period, ref, start, end)))


@router.get("/summary")
def report_summary(period: Period = "bulanan", ref: date | None = None, start: date | None = None, end: date | None = None,
                   business: Business = Depends(get_current_business), db: Session = Depends(get_db)):
    p = _period(period, ref, start, end)
    return ok({"period": {"key": p.key, "label": p.label, "range_label": p.range_label}, "summary": rs.summary_with_change(db, business.id, p)})


@router.get("/export")
def export(format: Literal["xlsx", "pdf"] = Query("pdf"), period: Period = "bulanan", ref: date | None = None,
           start: date | None = None, end: date | None = None,
           business: Business = Depends(get_current_business), db: Session = Depends(get_db)):
    p = _period(period, ref, start, end)
    data = rs.full_report(db, business.id, p)
    slug = f"laporan-untungin-{p.start.isoformat()}-{p.end.isoformat()}"
    if format == "xlsx":
        content = export_service.build_xlsx(business.name, data)
        media = "application/vnd.openxmlformats-officedocument.spreadsheetml.sheet"
    else:
        content = export_service.build_pdf(business.name, data)
        media = "application/pdf"
    return Response(content, media_type=media, headers={"Content-Disposition": f'attachment; filename="{slug}.{format}"'})
