"""Format angka, tanggal, dan nama bulan dalam Bahasa Indonesia."""
from datetime import date
from decimal import ROUND_HALF_UP, Decimal

MONTHS = ["Januari", "Februari", "Maret", "April", "Mei", "Juni", "Juli", "Agustus",
          "September", "Oktober", "November", "Desember"]
MONTHS_SHORT = ["Jan", "Feb", "Mar", "Apr", "Mei", "Jun", "Jul", "Agu", "Sep", "Okt", "Nov", "Des"]


def month_name(m: int) -> str:
    return MONTHS[m - 1]


def month_label(d: date) -> str:
    return f"{MONTHS[d.month - 1]} {d.year}"


def short_date(d: date) -> str:
    return f"{d.day} {MONTHS_SHORT[d.month - 1]}"


def long_date(d: date) -> str:
    return f"{d.day} {MONTHS_SHORT[d.month - 1]} {d.year}"


def rupiah(value) -> str:
    n = int(Decimal(value).quantize(Decimal("1"), rounding=ROUND_HALF_UP))
    sign = "-" if n < 0 else ""
    return f"{sign}Rp{abs(n):,}".replace(",", ".")


def num(value) -> float:
    """Decimal -> float untuk JSON."""
    if value is None:
        return 0.0
    return float(value)


def q2(value) -> Decimal:
    return Decimal(value).quantize(Decimal("0.01"), rounding=ROUND_HALF_UP)
