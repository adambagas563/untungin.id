"""Titik masuk FastAPI. Jalankan:  uvicorn main:app --host 127.0.0.1 --port 8000"""
import logging
from contextlib import asynccontextmanager

from fastapi import FastAPI
from fastapi.middleware.cors import CORSMiddleware
from sqlalchemy import select

from app.config import get_settings
from app.database import SessionLocal, engine
from app.middleware.errors import register_error_handlers, register_security_headers
from app.models import User
import app.models  # noqa: F401 — pastikan semua model ter-import sebelum create_all
from app.database import Base
from app.routers import ai, auth, calculator, categories, dashboard, products, profile, reports, transactions
from app.utils.security import hash_password
from app.utils.response import ok

logging.basicConfig(level=logging.INFO)
settings = get_settings()


def init_demo_account() -> None:
    """seed.sql membuat akun demo dengan hash placeholder. Saat pertama dijalankan, isi hash sesungguhnya
    dari DEMO_PASSWORD (hanya di luar mode production)."""
    if settings.is_production:
        return
    with SessionLocal() as db:
        user = db.scalars(select(User).where(User.email == "demo@untungin.id")).first()
        if user and user.password_hash.startswith("PLACEHOLDER"):
            user.password_hash = hash_password(settings.demo_password)
            db.commit()
            logging.getLogger("untungin").info("Akun demo siap: demo@untungin.id")


@asynccontextmanager
async def lifespan(_: FastAPI):
    settings.validate_for_runtime()
    # Buat tabel yang belum ada (aman dijalankan berulang; tidak menghapus data).
    try:
        Base.metadata.create_all(bind=engine)
        logging.getLogger("untungin").info("Tabel database siap.")
    except Exception:  # noqa: BLE001
        logging.getLogger("untungin").warning("Gagal membuat tabel otomatis.", exc_info=True)
    try:
        init_demo_account()
    except Exception:  # noqa: BLE001 - database mungkin belum diimpor
        logging.getLogger("untungin").warning("Lewati inisialisasi akun demo (database belum siap?)", exc_info=True)
    yield


app = FastAPI(title=settings.app_name, version="1.0.0", lifespan=lifespan,
              docs_url=None if settings.is_production else "/docs", redoc_url=None, openapi_url=None if settings.is_production else "/openapi.json")
app.add_middleware(CORSMiddleware, allow_origins=settings.cors_origin_list, allow_credentials=False,
                   allow_methods=["GET", "POST", "PUT", "DELETE"], allow_headers=["Authorization", "Content-Type"])
register_security_headers(app)
register_error_handlers(app)

for module in (auth, profile, dashboard, transactions, categories, products, calculator, reports, ai):
    app.include_router(module.router)
app.include_router(products.inventory_router)


@app.get("/api/health", tags=["Sistem"])
def health():
    import os
    import re
    from sqlalchemy import text
    db_ok = False
    db_error = None
    try:
        with SessionLocal() as db:
            db.execute(text("SELECT 1"))
        db_ok = True
    except Exception as e:
        db_error = str(e)
    # Sensor password dari URL untuk debug
    raw_url = settings.database_url
    db_url_safe = re.sub(r":[^@/]+@", ":***@", raw_url)
    # Tampilkan karakter-karakter di URL untuk debug spasi/newline
    url_chars = [f"{i}:{repr(c)}" for i, c in enumerate(raw_url) if not c.isalnum() and c not in ":/+@-.?=_"]
    # Tampilkan semua env keys yang berhubungan MySQL/DB untuk debug
    mysql_vars = {k: re.sub(r":[^@/]+@", ":***@", v) if "@" in v else ("***" if "password" in k.lower() or "secret" in k.lower() or "pass" in k.lower() else v)
                  for k, v in os.environ.items()
                  if any(x in k.upper() for x in ("MYSQL", "DATABASE", "DB_", "POSTGRES", "PG"))}
    return ok({"status": "ok" if db_ok else "degraded", "app": settings.app_name,
               "db": db_ok, "db_error": db_error,
               "db_url": db_url_safe, "url_special_chars": url_chars, "mysql_vars": mysql_vars})
