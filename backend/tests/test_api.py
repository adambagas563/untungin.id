"""Pengujian dasar. Jalankan dari folder backend:  pytest -q
Memakai SQLite in-memory sehingga tidak memerlukan MySQL."""
import os

os.environ["DATABASE_URL"] = "sqlite://"
os.environ["JWT_SECRET"] = "x" * 40

import pytest
from fastapi.testclient import TestClient

from app import models  # noqa: F401
from app.database import Base, engine  # noqa: E402
from main import app  # noqa: E402


@pytest.fixture()
def client():
    Base.metadata.drop_all(engine)
    Base.metadata.create_all(engine)
    with TestClient(app) as c:
        yield c


def register(client, email="a@x.id", name="Usaha A"):
    r = client.post("/api/auth/register", json={"full_name": "Budi Santoso", "business_name": name, "email": email,
                                                "password": "rahasia123", "accept_terms": True})
    assert r.status_code == 201, r.text
    return {"Authorization": "Bearer " + r.json()["data"]["access_token"]}


def cat_id(client, h, typ):
    return next(c["id"] for c in client.get("/api/categories", headers=h, params={"type": typ}).json()["data"])


def test_auth_flow_and_validation(client):
    h = register(client)
    assert client.get("/api/auth/me", headers=h).status_code == 200
    assert client.post("/api/auth/login", json={"email": "a@x.id", "password": "salah-salah"}).status_code == 401
    assert client.post("/api/auth/register", json={"full_name": "x", "business_name": "y", "email": "bukan-email", "password": "1", "accept_terms": False}).status_code == 422
    client.post("/api/auth/logout", headers=h)
    assert client.get("/api/auth/me", headers=h).status_code == 401


def test_transaction_crud_and_stock(client):
    h = register(client)
    p = client.post("/api/products", headers=h, json={"sku": "kop 1", "name": "Kopi", "unit": "kg", "stock": 10, "min_stock": 3}).json()["data"]
    assert p["sku"] == "KOP-1"
    tx = client.post("/api/transactions", headers=h, json={
        "type": "income", "transaction_date": "2026-06-30", "category_id": cat_id(client, h, "income"), "description": "Jual kopi",
        "items": [{"product_id": p["id"], "quantity": 4, "unit_price": 50000}]})
    assert tx.status_code == 201 and tx.json()["data"]["amount"] == 200000
    assert client.get(f"/api/products/{p['id']}", headers=h).json()["data"]["stock"] == 6
    too_many = client.post("/api/transactions", headers=h, json={
        "type": "income", "transaction_date": "2026-06-30", "category_id": cat_id(client, h, "income"), "description": "x",
        "items": [{"product_id": p["id"], "quantity": 99, "unit_price": 1}]})
    assert too_many.status_code == 422
    assert client.delete(f"/api/transactions/{tx.json()['data']['id']}", headers=h).status_code == 200
    assert client.get(f"/api/products/{p['id']}", headers=h).json()["data"]["stock"] == 10


def test_data_isolation(client):
    a, b = register(client, "a@x.id"), register(client, "b@x.id", "Usaha B")
    t = client.post("/api/transactions", headers=a, json={"type": "income", "transaction_date": "2026-06-01",
        "category_id": cat_id(client, a, "income"), "description": "Rahasia A", "amount": 1000}).json()["data"]
    assert client.get(f"/api/transactions/{t['id']}", headers=b).status_code == 404
    assert client.delete(f"/api/transactions/{t['id']}", headers=b).status_code == 404
    assert client.get("/api/transactions", headers=b).json()["data"] == []


def test_calculator_matches_design_example(client):
    h = register(client)
    r = client.post("/api/profit-calculator", headers=h, json={"product_name": "Kopi", "raw_material_cost": 180000,
        "packaging_cost": 60000, "operational_cost": 40000, "quantity": 40, "selling_price": 12000}).json()["data"]
    assert r["total_cost"] == 280000 and r["hpp_per_unit"] == 7000 and r["profit_per_unit"] == 5000
    assert round(r["margin_percent"], 1) == 41.7


def test_reports_and_ai_use_real_data(client):
    h = register(client)
    assert client.get("/api/dashboard", headers=h).status_code == 200
    rep = client.get("/api/reports", headers=h, params={"period": "bulanan"})
    assert rep.status_code == 200 and rep.json()["data"]["summary"]["income"] == 0
    ai = client.post("/api/ai/analyze", headers=h).json()["data"]
    assert ai["method"] == "rules" and ai["recommendations"]
    assert client.get("/api/reports/export", headers=h, params={"format": "xlsx"}).status_code == 200
    assert client.get("/api/reports/export", headers=h, params={"format": "pdf"}).status_code == 200


def test_password_policy(client):
    base = {"full_name": "Budi", "business_name": "Usaha", "email": "p@x.id", "accept_terms": True}
    for bad in ("abcdefgh", "12345678", "password123", "aaaa1111"):
        assert client.post("/api/auth/register", json={**base, "password": bad}).status_code == 422, bad


def test_excel_export_neutralizes_formulas(client):
    from io import BytesIO

    from openpyxl import load_workbook
    h = register(client)
    client.post("/api/transactions", headers=h, json={"type": "income", "transaction_date": "2026-06-01",
        "category_id": cat_id(client, h, "income"), "description": "=HYPERLINK(\"http://evil\",\"klik\")", "amount": 1000})
    r = client.get("/api/reports/export", headers=h, params={"format": "xlsx", "period": "tahunan", "ref": "2026-06-01"})
    ws = load_workbook(BytesIO(r.content))["Transaksi"]
    assert ws["C2"].data_type == "s"


def test_protected_endpoints_require_login(client):
    for path in ("/api/dashboard", "/api/transactions", "/api/products", "/api/reports", "/api/ai/recommendations"):
        assert client.get(path).status_code == 401


def test_reset_token_is_single_use(client, monkeypatch):
    monkeypatch.setenv("EXPOSE_DEV_RESET_LINK", "true")
    register(client)
    from sqlalchemy import select
    from app.database import SessionLocal
    from app.models import PasswordReset, User
    from app.utils.security import hash_token
    with SessionLocal() as db:
        uid = db.scalars(select(User)).first().id
        db.add(PasswordReset(user_id=uid, token_hash=hash_token("t" * 40), expires_at=__import__("datetime").datetime(2999, 1, 1)))
        db.commit()
    ok = client.post("/api/auth/reset-password", json={"token": "t" * 40, "password": "BaruAman123"})
    assert ok.status_code == 200
    again = client.post("/api/auth/reset-password", json={"token": "t" * 40, "password": "LainAman123"})
    assert again.status_code == 400
    assert client.post("/api/auth/login", json={"email": "a@x.id", "password": "BaruAman123"}).status_code == 200
