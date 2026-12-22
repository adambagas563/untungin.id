"""Ekspor laporan ke Excel (.xlsx) dan PDF."""
from io import BytesIO
from xml.sax.saxutils import escape

from openpyxl import Workbook
from openpyxl.styles import Alignment, Font, PatternFill
from openpyxl.utils import get_column_letter
from reportlab.lib import colors
from reportlab.lib.pagesizes import A4
from reportlab.lib.styles import ParagraphStyle, getSampleStyleSheet
from reportlab.lib.units import cm
from reportlab.platypus import Paragraph, SimpleDocTemplate, Spacer, Table, TableStyle

from app.utils.formatting import rupiah

_TRIGGERS = ("=", "+", "-", "@", "\t", "\r")


def _text_only(sheet) -> None:
    """Teks dari pengguna yang diawali = + - @ dipaksa menjadi teks agar tidak dieksekusi Excel sebagai rumus."""
    for row in sheet.iter_rows():
        for cell in row:
            if isinstance(cell.value, str) and cell.value[:1] in _TRIGGERS:
                cell.data_type = "s"


GREEN = "0B7A3B"
DARK = "10291F"


def _fmt_pct(v):
    return "-" if v is None else f"{v:+.1f}%".replace(".", ",")


def build_xlsx(business_name: str, report: dict) -> bytes:
    wb = Workbook()
    ws = wb.active
    ws.title = "Ringkasan"
    head_font = Font(bold=True, color="FFFFFF")
    head_fill = PatternFill("solid", fgColor=GREEN)

    ws["A1"] = f"Laporan {business_name}"
    ws["A1"].font = Font(bold=True, size=14)
    ws["A2"] = f"Periode: {report['period']['label']} ({report['period']['range_label']})"
    s = report["summary"]
    rows = [("Total pemasukan", s["income"]), ("Total pengeluaran", s["expense"]), ("Laba bersih", s["profit"]),
            ("Margin laba bersih (%)", s["margin"] if s["margin"] is not None else "-"), ("Jumlah transaksi", s["count"])]
    for i, (k, v) in enumerate(rows, start=4):
        ws.cell(i, 1, k).font = Font(bold=True)
        ws.cell(i, 2, v)
        if isinstance(v, (int, float)) and "Margin" not in k and "Jumlah" not in k:
            ws.cell(i, 2).number_format = '"Rp"#,##0'
    ws.column_dimensions["A"].width, ws.column_dimensions["B"].width = 28, 20

    def table(title, headers, data, money_cols=()):
        sheet = wb.create_sheet(title)
        sheet.append(headers)
        for c in range(1, len(headers) + 1):
            cell = sheet.cell(1, c)
            cell.font, cell.fill = head_font, head_fill
            sheet.column_dimensions[get_column_letter(c)].width = 22
        for r in data:
            sheet.append(r)
        for row in sheet.iter_rows(min_row=2):
            for c in money_cols:
                row[c].number_format = '"Rp"#,##0'
        sheet.freeze_panes = "A2"
        return sheet

    ser = report["series"]
    table("Arus kas", ["Periode", "Pemasukan", "Pengeluaran", "Laba"],
          [[l, i, e, p] for l, i, e, p in zip(ser["labels"], ser["income"], ser["expense"], ser["profit"])], (1, 2, 3))
    table("Kategori", ["Jenis", "Kategori", "Total", "Jumlah transaksi", "Porsi (%)"],
          [["Pemasukan", c["name"], c["total"], c["count"], c["share"]] for c in report["categories"]["income"]]
          + [["Pengeluaran", c["name"], c["total"], c["count"], c["share"]] for c in report["categories"]["expense"]], (2,))
    table("Produk", ["Produk", "Terjual", "Pendapatan", "Estimasi laba kotor"],
          [[p["name"], p["quantity"], p["revenue"], p["estimated_profit"] if p["estimated_profit"] is not None else "-"] for p in report["products"]], (2, 3))
    t = table("Transaksi", ["Tanggal", "Jenis", "Keterangan", "Kategori", "Metode", "Jumlah"],
              [[x["transaction_date"], "Pemasukan" if x["type"] == "income" else "Pengeluaran", x["description"],
                x["category"]["name"], x["payment_method"], x["amount"]] for x in report["transactions"]], (5,))
    t.column_dimensions["C"].width = 40
    for sheet in wb.worksheets:
        for row in sheet.iter_rows():
            for cell in row:
                if cell.alignment is None or not cell.alignment.wrap_text:
                    cell.alignment = Alignment(vertical="top")
    for sheet in wb.worksheets:
        _text_only(sheet)
    buf = BytesIO()
    wb.save(buf)
    return buf.getvalue()


def build_pdf(business_name: str, report: dict) -> bytes:
    buf = BytesIO()
    doc = SimpleDocTemplate(buf, pagesize=A4, leftMargin=1.8 * cm, rightMargin=1.8 * cm, topMargin=1.6 * cm, bottomMargin=1.6 * cm,
                            title=f"Laporan {business_name}")
    styles = getSampleStyleSheet()
    h1 = ParagraphStyle("h1", parent=styles["Title"], textColor=colors.HexColor("#" + DARK), alignment=0, fontSize=18)
    h2 = ParagraphStyle("h2", parent=styles["Heading2"], textColor=colors.HexColor("#" + GREEN), fontSize=12, spaceBefore=12)
    body = styles["BodyText"]

    def tbl(data, widths=None, align_right=()):
        t = Table(data, colWidths=widths, repeatRows=1)
        st = [("BACKGROUND", (0, 0), (-1, 0), colors.HexColor("#" + GREEN)), ("TEXTCOLOR", (0, 0), (-1, 0), colors.white),
              ("FONTSIZE", (0, 0), (-1, -1), 8.5), ("ROWBACKGROUNDS", (0, 1), (-1, -1), [colors.white, colors.HexColor("#F3F7F4")]),
              ("GRID", (0, 0), (-1, -1), 0.25, colors.HexColor("#D5DDD8")), ("VALIGN", (0, 0), (-1, -1), "MIDDLE")]
        for c in align_right:
            st.append(("ALIGN", (c, 0), (c, -1), "RIGHT"))
        t.setStyle(TableStyle(st))
        return t

    s = report["summary"]
    el = [Paragraph(escape(f"Laporan {business_name}"), h1),
          Paragraph(escape(f"{report['period']['label']} - {report['period']['range_label']}"), body), Spacer(1, 8)]
    el.append(tbl([["Ringkasan", ""], ["Total pemasukan", rupiah(s["income"])], ["Total pengeluaran", rupiah(s["expense"])],
                   ["Laba bersih", rupiah(s["profit"])],
                   ["Margin laba bersih", "-" if s["margin"] is None else f"{s['margin']:.1f}%".replace(".", ",")],
                   ["Jumlah transaksi", str(s["count"])]], [8 * cm, 6 * cm], (1,)))
    ser = report["series"]
    el += [Paragraph("Arus kas", h2),
           tbl([["Periode", "Pemasukan", "Pengeluaran", "Laba"]] + [[l, rupiah(i), rupiah(e), rupiah(p)] for l, i, e, p in
                zip(ser["labels"], ser["income"], ser["expense"], ser["profit"])], None, (1, 2, 3))]
    for key, title in (("income", "Pemasukan per kategori"), ("expense", "Pengeluaran per kategori")):
        if report["categories"][key]:
            el += [Paragraph(title, h2), tbl([["Kategori", "Total", "Porsi"]] + [[c["name"], rupiah(c["total"]), f"{c['share']:.0f}%"] for c in report["categories"][key]], None, (1, 2))]
    if report["products"]:
        el += [Paragraph("Produk terlaris", h2), tbl([["Produk", "Terjual", "Pendapatan"]] + [[p["name"], f"{p['quantity']:g}", rupiah(p["revenue"])] for p in report["products"]], None, (1, 2))]
    if report["transactions"]:
        el += [Paragraph(f"Transaksi (maks. 100 dari {report['transactions_total']})", h2),
               tbl([["Tanggal", "Keterangan", "Kategori", "Jumlah"]] + [[x["transaction_date"], x["description"][:46], x["category"]["name"],
                    ("+" if x["type"] == "income" else "-") + rupiah(x["amount"])] for x in report["transactions"]], [2.4 * cm, 7.2 * cm, 3.6 * cm, 3.6 * cm], (3,))]
    doc.build(el)
    return buf.getvalue()
