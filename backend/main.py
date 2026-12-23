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
    return ok({"status": "ok", "app": settings.app_name})


@app.get("/api/debug/email-config", tags=["Sistem"])
def debug_email_config():
    """Endpoint debug sementara — tampilkan konfigurasi email (tanpa password) dan test kirim."""
    return ok({
        "smtp_host":    settings.smtp_host or "(kosong)",
        "smtp_port":    settings.smtp_port,
        "smtp_user":    settings.smtp_user or "(kosong)",
        "smtp_pass_set": bool(settings.smtp_password),
        "smtp_from":    settings.smtp_from,
        "smtp_starttls": settings.smtp_starttls,
        "brevo_key_set": bool(settings.brevo_api_key and "GANTI" not in settings.brevo_api_key),
        "brevo_sender": settings.brevo_sender_email,
        "app_env":      settings.app_env,
        "frontend_url": settings.frontend_url,
    })


@app.post("/api/debug/test-email", tags=["Sistem"])
def debug_test_email():
    """Kirim email test ke smtp_user untuk verifikasi konfigurasi SMTP."""
    import logging, io
    from app.services.email_service import send_email
    # Tangkap log output
    log_capture = io.StringIO()
    handler = logging.StreamHandler(log_capture)
    handler.setLevel(logging.DEBUG)
    logger = logging.getLogger("untungin.email")
    logger.addHandler(handler)
    old_level = logger.level
    logger.setLevel(logging.DEBUG)

    s = settings
    result = send_email(
        s.smtp_user or "test@example.com",
        "Test Email Untungin.id",
        "Ini adalah email test dari Untungin.id backend di Railway.",
    )
    logger.setLevel(old_level)
    logger.removeHandler(handler)
    return ok({"sent": result, "log": log_capture.getvalue(), "smtp_host": s.smtp_host, "smtp_user": s.smtp_user})
