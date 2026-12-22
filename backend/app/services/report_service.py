"""Agregasi data keuangan: ringkasan, seri grafik, kategori, produk, dan perbandingan periode."""
import calendar
from dataclasses import dataclass, field
from datetime import date, timedelta
from decimal import Decimal

from sqlalchemy import case, func, select
from sqlalchemy.orm import Session

from app.models import Category, Product, Transaction, TransactionItem
from app.utils.formatting import MONTHS, MONTHS_SHORT, long_date, month_label, num, short_date
from app.utils.response import AppError

PERIODS = ("harian", "mingguan", "bulanan", "tahunan", "kustom")
ZERO = Decimal("0")


@dataclass
class Period:
    key: str
    start: date
    end: date
    prev_start: date
    prev_end: date
    label: str
    range_label: str
    compare_label: str
    labels: list[str] = field(default_factory=list)
    _index: callable = None  # type: ignore[assignment]

    def index_of(self, d: date) -> int:
        return self._index(d)


def _range_label(start: date, end: date) -> str:
    if start.year == end.year and start.month == end.month:
        return f"{start.day}–{end.day} {MONTHS[end.month - 1]} {end.year}"
    return f"{long_date(start)} – {long_date(end)}"


def resolve_period(key: str, ref: date, start: date | None = None, end: date | None = None) -> Period:
    if key not in PERIODS:
        raise AppError(422, "validation_error", "Periode tidak dikenal.", [{"field": "period", "message": "Pilih harian, mingguan, bulanan, tahunan, atau kustom."}])
    if key == "harian":
        s, e = ref - timedelta(days=6), ref
        labels = [short_date(s + timedelta(days=i)) for i in range(7)]
        return Period(key, s, e, s - timedelta(days=7), s - timedelta(days=1), "7 hari terakhir", _range_label(s, e),
                      "7 hari sebelumnya", labels, lambda d: (d - s).days)
    if key == "mingguan":
        s, e = ref - timedelta(days=27), ref
        return Period(key, s, e, s - timedelta(days=28), s - timedelta(days=1), "4 pekan terakhir", _range_label(s, e),
                      "4 pekan sebelumnya", [f"Pekan {i}" for i in range(1, 5)], lambda d: min((d - s).days // 7, 3))
    if key == "bulanan":
        s = ref.replace(day=1)
        e = ref.replace(day=calendar.monthrange(ref.year, ref.month)[1])
        pe = s - timedelta(days=1)
        ps = pe.replace(day=1)
        today = date.today()
        if s <= today <= e:  # bulan berjalan: bandingkan dengan rentang hari yang sama di bulan lalu
            pe = min(ps + timedelta(days=today.day - 1), pe)
        return Period(key, s, e, ps, pe, month_label(s), _range_label(s, e), MONTHS[pe.month - 1],
                      [f"Pekan {i}" for i in range(1, 5)], lambda d: min((d.day - 1) // 7, 3))
    if key == "tahunan":
        s, e = date(ref.year, 1, 1), date(ref.year, 12, 31)
        return Period(key, s, e, date(ref.year - 1, 1, 1), date(ref.year - 1, 12, 31), f"Tahun {ref.year}",
                      f"1 Jan – 31 Des {ref.year}", str(ref.year - 1), list(MONTHS_SHORT), lambda d: d.month - 1)
    # kustom
    if not start or not end or end < start:
        raise AppError(422, "validation_error", "Tanggal mulai dan akhir wajib diisi dan berurutan.")
    days = (end - start).days + 1
    if days > 731:
        raise AppError(422, "validation_error", "Rentang maksimal 2 tahun.")
    prev_end = start - timedelta(days=1)
    prev_start = prev_end - timedelta(days=days - 1)
    if days <= 62:
        labels = [short_date(start + timedelta(days=i)) for i in range(days)]
        idx = lambda d: (d - start).days  # noqa: E731
    else:
        n_months = (end.year - start.year) * 12 + end.month - start.month + 1
        labels = []
        for i in range(n_months):
            m = start.month - 1 + i
            labels.append(f"{MONTHS_SHORT[m % 12]} {str((start.year + m // 12) % 100).zfill(2)}")
        idx = lambda d: (d.year - start.year) * 12 + d.month - start.month  # noqa: E731
    return Period("kustom", start, end, prev_start, prev_end, "Rentang kustom", _range_label(start, end),
                  "periode sebelumnya", labels, idx)


def daily_totals(db: Session, business_id: int, start: date, end: date) -> dict[tuple[date, str], Decimal]:
    rows = db.execute(
        select(Transaction.transaction_date, Transaction.type, func.sum(Transaction.amount))
        .where(Transaction.business_id == business_id, Transaction.transaction_date >= start, Transaction.transaction_date <= end)
        .group_by(Transaction.transaction_date, Transaction.type)
    ).all()
    return {(d, t): Decimal(total) for d, t, total in rows}


def totals_for(db: Session, business_id: int, start: date, end: date) -> dict:
    row = db.execute(
        select(
            func.coalesce(func.sum(case((Transaction.type == "income", Transaction.amount), else_=0)), 0),
            func.coalesce(func.sum(case((Transaction.type == "expense", Transaction.amount), else_=0)), 0),
            func.count(Transaction.id),
        ).where(Transaction.business_id == business_id, Transaction.transaction_date >= start, Transaction.transaction_date <= end)
    ).one()
    income, expense = Decimal(row[0]), Decimal(row[1])
    profit = income - expense
    margin = (profit / income * 100) if income > 0 else None
    return {"income": income, "expense": expense, "profit": profit, "margin": margin, "count": row[2]}


def pct_change(cur: Decimal, prev: Decimal) -> float | None:
    if prev == 0:
        return None
    return round(float((cur - prev) / abs(prev) * 100), 1)


def summary_with_change(db: Session, business_id: int, p: Period) -> dict:
    cur = totals_for(db, business_id, p.start, p.end)
    prev = totals_for(db, business_id, p.prev_start, p.prev_end)
    return {
        "income": num(cur["income"]), "expense": num(cur["expense"]), "profit": num(cur["profit"]),
        "margin": round(float(cur["margin"]), 1) if cur["margin"] is not None else None,
        "count": cur["count"],
        "change": {
            "income": pct_change(cur["income"], prev["income"]),
            "expense": pct_change(cur["expense"], prev["expense"]),
            "profit": pct_change(cur["profit"], prev["profit"]),
        },
        "previous": {"income": num(prev["income"]), "expense": num(prev["expense"]), "profit": num(prev["profit"])},
        "compare_label": p.compare_label,
    }


def series_for(db: Session, business_id: int, p: Period) -> dict:
    n = len(p.labels)
    income, expense = [ZERO] * n, [ZERO] * n
    for (d, t), total in daily_totals(db, business_id, p.start, p.end).items():
        i = p.index_of(d)
        if 0 <= i < n:
            if t == "income":
                income[i] += total
            else:
                expense[i] += total
    return {
        "labels": p.labels, "income": [num(v) for v in income], "expense": [num(v) for v in expense],
        "profit": [num(a - b) for a, b in zip(income, expense)],
    }


def daily_series(db: Session, business_id: int, start: date, end: date) -> dict:
    totals = daily_totals(db, business_id, start, end)
    labels, income, expense = [], [], []
    d = start
    while d <= end:
        labels.append(d.isoformat())
        income.append(num(totals.get((d, "income"), ZERO)))
        expense.append(num(totals.get((d, "expense"), ZERO)))
        d += timedelta(days=1)
    return {"labels": labels, "income": income, "expense": expense}


def category_breakdown(db: Session, business_id: int, start: date, end: date) -> dict:
    rows = db.execute(
        select(Category.name, Transaction.type, func.sum(Transaction.amount), func.count(Transaction.id))
        .join(Category, Category.id == Transaction.category_id)
        .where(Transaction.business_id == business_id, Transaction.transaction_date >= start, Transaction.transaction_date <= end)
        .group_by(Category.name, Transaction.type)
        .order_by(func.sum(Transaction.amount).desc())
    ).all()
    out = {"income": [], "expense": []}
    totals = {"income": ZERO, "expense": ZERO}
    for _, t, total, _c in rows:
        totals[t] += Decimal(total)
    for name, t, total, count in rows:
        share = float(Decimal(total) / totals[t] * 100) if totals[t] > 0 else 0
        out[t].append({"name": name, "total": num(total), "count": count, "share": round(share, 1)})
    return out


def product_performance(db: Session, business_id: int, start: date, end: date, limit: int = 10) -> list[dict]:
    rows = db.execute(
        select(
            TransactionItem.product_name, func.sum(TransactionItem.quantity), func.sum(TransactionItem.subtotal),
            func.max(Product.cost_price), func.max(Product.unit), func.max(TransactionItem.product_id),
        )
        .join(Transaction, Transaction.id == TransactionItem.transaction_id)
        .outerjoin(Product, Product.id == TransactionItem.product_id)
        .where(Transaction.business_id == business_id, Transaction.type == "income",
               Transaction.transaction_date >= start, Transaction.transaction_date <= end)
        .group_by(TransactionItem.product_name)
        .order_by(func.sum(TransactionItem.subtotal).desc())
        .limit(limit)
    ).all()
    result = []
    for name, qty, revenue, cost, unit, pid in rows:
        est_profit = None
        if pid is not None and cost is not None and Decimal(cost) > 0:
            est_profit = num(Decimal(revenue) - Decimal(qty) * Decimal(cost))
        result.append({"name": name, "quantity": num(qty), "unit": unit, "revenue": num(revenue), "estimated_profit": est_profit})
    return result


def full_report(db: Session, business_id: int, p: Period) -> dict:
    from app.services.transaction_service import list_transactions, tx_to_dict

    rows, _totals, count = list_transactions(db, business_id, None, None, p.start, p.end, None, None, 1, 100)
    return {
        "period": {"key": p.key, "label": p.label, "range_label": p.range_label, "start": p.start.isoformat(),
                   "end": p.end.isoformat(), "compare_label": p.compare_label},
        "summary": summary_with_change(db, business_id, p),
        "series": series_for(db, business_id, p),
        "categories": category_breakdown(db, business_id, p.start, p.end),
        "products": product_performance(db, business_id, p.start, p.end),
        "transactions": [tx_to_dict(t) for t in rows],
        "transactions_total": count,
    }
