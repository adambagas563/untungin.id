"""Saran usaha.

Semua angka berasal dari data pengguna di database (tidak dikarang):
1. `build_recommendations` menurunkan saran dari aturan yang dihitung dari data transaksi, stok, dan harga.
2. Jika ANTHROPIC_API_KEY diisi, ringkasan naratif tambahan dibuat oleh model bahasa dari fakta yang sama.
   Tanpa kunci API, hanya saran berbasis aturan yang ditampilkan dan antarmuka menyebutkannya dengan jelas.
"""
import json
import logging
import math
import urllib.error
import urllib.request
from datetime import date, timedelta
from decimal import Decimal

from sqlalchemy import delete, func, select
from sqlalchemy.orm import Session

from app.config import get_settings
from app.models import AIRecommendation, Business, Product
from app.services import report_service as rs
from app.services.inventory_service import fmt_qty, stock_status
from app.utils.formatting import MONTHS, num, rupiah

log = logging.getLogger("untungin.ai")


def collect_facts(db: Session, business: Business, today: date) -> dict:
    start = today.replace(day=1)
    prev_end_full = start - timedelta(days=1)
    prev_start = prev_end_full.replace(day=1)
    prev_end = min(prev_start + timedelta(days=today.day - 1), prev_end_full)

    cur = rs.totals_for(db, business.id, start, today)
    prev = rs.totals_for(db, business.id, prev_start, prev_end)
    cats = rs.category_breakdown(db, business.id, start, today)
    products_perf = rs.product_performance(db, business.id, today - timedelta(days=30), today, limit=5)

    products = db.scalars(select(Product).where(Product.business_id == business.id)).all()
    stock_issues = []
    for p in products:
        st = stock_status(p.stock, p.min_stock)
        if st != "aman":
            stock_issues.append({"name": p.name, "unit": p.unit, "stock": num(p.stock), "min_stock": num(p.min_stock), "status": st})
    stock_issues.sort(key=lambda x: (0 if x["status"] == "habis" else 1, x["stock"] / x["min_stock"] if x["min_stock"] else 1))

    low_margin = []
    for p in products:
        if p.sell_price and p.cost_price and Decimal(p.sell_price) > 0 and Decimal(p.cost_price) > 0:
            margin = float((Decimal(p.sell_price) - Decimal(p.cost_price)) / Decimal(p.sell_price) * 100)
            if margin < 20:
                low_margin.append({"name": p.name, "sell_price": num(p.sell_price), "cost_price": num(p.cost_price), "margin": round(margin, 1)})
    low_margin.sort(key=lambda x: x["margin"])

    return {
        "business": business.name,
        "period": {"label": f"{MONTHS[today.month - 1]} {today.year} (1–{today.day})", "compare": f"{prev_start.day}–{prev_end.day} {MONTHS[prev_end.month - 1]}"},
        "current": {k: (num(v) if isinstance(v, Decimal) else v) for k, v in cur.items()},
        "previous": {k: (num(v) if isinstance(v, Decimal) else v) for k, v in prev.items()},
        "expense_categories": cats["expense"][:5],
        "top_products_30d": products_perf,
        "stock_issues": stock_issues,
        "low_margin_products": low_margin,
        "product_count": len(products),
    }


def build_recommendations(f: dict) -> list[dict]:
    recs: list[dict] = []
    cur, prev = f["current"], f["previous"]
    income, expense, profit = cur["income"], cur["expense"], cur["profit"]

    if cur["count"] == 0 and f["product_count"] == 0:
        return [{
            "category": "umum", "priority": 3, "title": "Catat transaksi pertama Anda.",
            "body": "Belum ada transaksi atau barang yang tercatat. Mulai dari satu pemasukan atau pengeluaran agar saran bisa dihitung dari data usaha Anda.",
            "action_label": "Tambah transaksi", "action_url": "tambah-transaksi.php",
        }]

    # 1. Stok
    issues = f["stock_issues"]
    if issues:
        first = issues[0]
        others = [i["name"] for i in issues[1:4]]
        if first["status"] == "habis":
            body = f"Stok {first['name']} habis (minimum {fmt_qty(first['min_stock'])} {first['unit']}). Isi ulang agar penjualan tidak terhenti."
        else:
            body = (f"Stok tersisa {fmt_qty(first['stock'])} {first['unit']}, sedangkan batas minimum Anda "
                    f"{fmt_qty(first['min_stock'])} {first['unit']}. Tinjau kebutuhan penjualan sebelum memesan.")
        if others:
            body += " Barang lain yang perlu dicek: " + ", ".join(others) + "."
        recs.append({"category": "stok", "priority": 1 if first["status"] == "habis" else 2,
                     "title": f"Isi ulang stok {first['name']}.",
                     "body": body, "action_label": "Tinjau inventaris", "action_url": "inventaris.php"})

    # 2. Rugi / margin tipis
    if income > 0 and profit < 0:
        recs.append({"category": "laba", "priority": 1, "title": "Pengeluaran melebihi pemasukan bulan ini.",
                     "body": f"Sampai hari ini pemasukan {rupiah(income)} dan pengeluaran {rupiah(expense)}, selisihnya {rupiah(profit)}. Periksa kategori pengeluaran terbesar di laporan.",
                     "action_label": "Buka laporan", "action_url": "laporan.php"})
    elif income > 0 and cur["margin"] is not None and cur["margin"] < 15:
        recs.append({"category": "laba", "priority": 2, "title": "Margin laba bersih tergolong tipis.",
                     "body": f"Margin laba bersih bulan ini {cur['margin']:.1f}% (laba {rupiah(profit)} dari pemasukan {rupiah(income)}). Tinjau harga jual dan biaya terbesar.",
                     "action_label": "Buka kalkulator laba", "action_url": "hitung-laba.php"})

    # 3. Kenaikan pengeluaran
    if prev["expense"] > 0 and expense > prev["expense"] * 1.15:
        pct = (expense - prev["expense"]) / prev["expense"] * 100
        top = f["expense_categories"][0] if f["expense_categories"] else None
        extra = f" Kategori terbesar: {top['name']} ({rupiah(top['total'])}, {top['share']:.0f}% dari pengeluaran)." if top else ""
        recs.append({"category": "pengeluaran", "priority": 2, "title": "Tinjau pengeluaran yang naik.",
                     "body": f"Pengeluaran bulan ini {rupiah(expense)}, naik {pct:.0f}% dibanding periode yang sama bulan lalu ({rupiah(prev['expense'])}).{extra}",
                     "action_label": "Buka laporan", "action_url": "laporan.php"})
    elif income > 0 and expense / income > 0.7 and profit >= 0:
        top = f["expense_categories"][0] if f["expense_categories"] else None
        extra = f" Terbesar: {top['name']} ({rupiah(top['total'])})." if top else ""
        recs.append({"category": "pengeluaran", "priority": 3, "title": "Pengeluaran menyerap sebagian besar pemasukan.",
                     "body": f"Pengeluaran {rupiah(expense)} setara {expense / income * 100:.0f}% dari pemasukan {rupiah(income)}.{extra}",
                     "action_label": "Buka laporan", "action_url": "laporan.php"})

    # 4. Harga jual
    if f["low_margin_products"]:
        p = f["low_margin_products"][0]
        rec_price = math.ceil(p["cost_price"] / 0.7 / 100) * 100
        recs.append({"category": "harga", "priority": 2, "title": f"Cek harga jual {p['name']}.",
                     "body": f"Harga jual {rupiah(p['sell_price'])} dengan modal {rupiah(p['cost_price'])} hanya memberi margin {p['margin']:.1f}%. "
                             f"Untuk target margin 30%, harga jual sekitar {rupiah(rec_price)}. Gunakan angka ini sebagai titik awal.",
                     "action_label": "Buka kalkulator laba", "action_url": "hitung-laba.php"})

    # 5. Penjualan turun
    if prev["income"] > 0 and income < prev["income"] * 0.85:
        pct = (prev["income"] - income) / prev["income"] * 100
        tip = ""
        if f["top_products_30d"]:
            tip = f" Produk dengan penjualan terbesar 30 hari terakhir: {f['top_products_30d'][0]['name']}; pertimbangkan promo atau paket untuk produk lain."
        recs.append({"category": "penjualan", "priority": 3, "title": "Pemasukan turun dibanding bulan lalu.",
                     "body": f"Pemasukan {rupiah(income)}, turun {pct:.0f}% dari {rupiah(prev['income'])} pada periode yang sama bulan lalu.{tip}",
                     "action_label": "Buka laporan", "action_url": "laporan.php"})

    # 6. Produk paling menguntungkan
    best = next((p for p in sorted(f["top_products_30d"], key=lambda x: x["estimated_profit"] or -1, reverse=True) if p["estimated_profit"]), None)
    if best:
        recs.append({"category": "penjualan", "priority": 4, "title": f"{best['name']} paling menguntungkan.",
                     "body": f"Dalam 30 hari terakhir {best['name']} terjual {fmt_qty(best['quantity'])} dengan pendapatan {rupiah(best['revenue'])} "
                             f"dan estimasi laba kotor {rupiah(best['estimated_profit'])} (berdasarkan harga modal saat ini). Jaga stoknya dan jadikan produk andalan.",
                     "action_label": "Buka laporan", "action_url": "laporan.php"})
    elif f["top_products_30d"]:
        t = f["top_products_30d"][0]
        recs.append({"category": "penjualan", "priority": 4, "title": f"{t['name']} paling laku.",
                     "body": f"Dalam 30 hari terakhir {t['name']} menghasilkan {rupiah(t['revenue'])} dari {fmt_qty(t['quantity'])} terjual. "
                             "Isi harga modal di inventaris agar laba per produk bisa dihitung.",
                     "action_label": "Buka inventaris", "action_url": "inventaris.php"})

    if not recs:
        recs.append({"category": "umum", "priority": 5, "title": "Tidak ada hal mendesak saat ini.",
                     "body": f"Sampai hari ini pemasukan {rupiah(income)}, pengeluaran {rupiah(expense)}, dan laba bersih {rupiah(profit)}. Stok dan harga jual berada dalam batas yang Anda atur.",
                     "action_label": "Buka laporan", "action_url": "laporan.php"})
    recs.sort(key=lambda r: r["priority"])
    return recs


def llm_narrative(facts: dict) -> str | None:
    s = get_settings()
    if not s.anthropic_api_key:
        return None
    system = ("Anda asisten keuangan untuk pemilik UMKM Indonesia. Jawab dalam Bahasa Indonesia yang sederhana. "
              "Gunakan HANYA angka yang ada pada data JSON; jangan mengarang atau memperkirakan angka lain. "
              "Jika data tidak cukup, katakan apa yang perlu dicatat. Beri ringkasan kondisi usaha lalu maksimal 3 langkah konkret. Maksimal 150 kata. "
              "Bukan nasihat keuangan atau hukum profesional.")
    body = json.dumps({
        "model": s.anthropic_model, "max_tokens": 600, "system": system,
        "messages": [{"role": "user", "content": "Data usaha (JSON):\n" + json.dumps(facts, ensure_ascii=False)}],
    }).encode("utf-8")
    req = urllib.request.Request(
        "https://api.anthropic.com/v1/messages", data=body, method="POST",
        headers={"content-type": "application/json", "x-api-key": s.anthropic_api_key, "anthropic-version": "2023-06-01"},
    )
    try:
        with urllib.request.urlopen(req, timeout=30) as resp:  # noqa: S310 - URL tetap
            payload = json.loads(resp.read().decode("utf-8"))
        text = "".join(b.get("text", "") for b in payload.get("content", []) if b.get("type") == "text").strip()
        return text or None
    except (urllib.error.URLError, TimeoutError, ValueError, OSError):
        log.exception("Pemanggilan API AI gagal")
        return None


def rec_to_dict(r: AIRecommendation) -> dict:
    return {"id": r.id, "category": r.category, "priority": r.priority, "title": r.title, "body": r.body,
            "action_label": r.action_label, "action_url": r.action_url, "source": r.source,
            "created_at": r.created_at.isoformat() if r.created_at else None}


def analyze(db: Session, business: Business, today: date | None = None) -> dict:
    today = today or date.today()
    facts = collect_facts(db, business, today)
    recs = build_recommendations(facts)
    narrative = llm_narrative(facts)

    db.execute(delete(AIRecommendation).where(AIRecommendation.business_id == business.id))
    rows = []
    for r in recs:
        row = AIRecommendation(business_id=business.id, source="rules", data_snapshot=None, **r)
        db.add(row)
        rows.append(row)
    narrative_row = None
    if narrative:
        narrative_row = AIRecommendation(business_id=business.id, category="ringkasan", priority=0, title="Ringkasan dari asisten AI",
                                         body=narrative, source="llm", data_snapshot=None)  # jangan simpan data keuangan mentah
        db.add(narrative_row)
    db.commit()
    return load_saved(db, business, rows_hint=True)


def load_saved(db: Session, business: Business, rows_hint: bool = False) -> dict:
    rows = db.scalars(select(AIRecommendation).where(AIRecommendation.business_id == business.id, AIRecommendation.is_dismissed.is_(False))
                      .order_by(AIRecommendation.priority, AIRecommendation.id)).all()
    llm = next((r for r in rows if r.source == "llm"), None)
    rules = [rec_to_dict(r) for r in rows if r.source == "rules"]
    generated_at = db.scalar(select(func.max(AIRecommendation.created_at)).where(AIRecommendation.business_id == business.id))
    return {
        "recommendations": rules,
        "narrative": rec_to_dict(llm) if llm else None,
        "generated_at": generated_at.isoformat() if generated_at else None,
        "ai_configured": bool(get_settings().anthropic_api_key),
        "method": "llm+rules" if llm else "rules",
    }
