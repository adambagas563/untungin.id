from datetime import datetime, timedelta, timezone

from fastapi import APIRouter, BackgroundTasks, Depends, Request
from sqlalchemy import select, update
from sqlalchemy.orm import Session

from app.config import get_settings
from app.database import get_db
from app.middleware.auth import get_current_business, get_current_user
from app.models import Business, PasswordReset, User
from app.schemas.auth import ForgotPasswordIn, LoginIn, RegisterIn, ResetPasswordIn
from app.services.email_service import send_reset_email
from app.services.transaction_service import create_default_categories
from app.utils.network import client_ip
from app.utils.rate_limit import check_rate_limit, reset_rate_limit
from app.utils.response import AppError, ok
from app.utils.security import (
    create_access_token, generate_reset_token, hash_password, hash_token, verify_password,
)

router = APIRouter(prefix="/api/auth", tags=["Autentikasi"])

_DUMMY_HASH: str | None = None


def _dummy_hash() -> str:
    global _DUMMY_HASH
    if _DUMMY_HASH is None:
        _DUMMY_HASH = hash_password("dummy-password-for-timing")
    return _DUMMY_HASH


def _client_ip(request: Request) -> str:
    return client_ip(request)


def session_payload(user: User, business: Business) -> dict:
    token, expires_in = create_access_token(user.id, user.token_version)
    return {
        "access_token": token, "token_type": "bearer", "expires_in": expires_in,
        "user": user_dict(user), "business": business_dict(business),
    }


def user_dict(user: User) -> dict:
    return {"id": user.id, "full_name": user.full_name, "email": user.email}


def business_dict(b: Business) -> dict:
    return {"id": b.id, "name": b.name, "business_type": b.business_type, "phone": b.phone,
            "plan": b.plan, "is_demo": bool(b.is_demo)}


@router.post("/register", status_code=201)
def register(data: RegisterIn, request: Request, db: Session = Depends(get_db)):
    check_rate_limit(f"register:{_client_ip(request)}", 10, 3600)
    email = data.email.lower()
    if db.scalars(select(User).where(User.email == email)).first():
        raise AppError(409, "email_taken", "Email sudah terdaftar. Silakan masuk.",
                       [{"field": "email", "message": "Email sudah terdaftar."}])
    user = User(full_name=data.full_name, email=email, password_hash=hash_password(data.password))
    db.add(user)
    db.flush()
    business = Business(owner_id=user.id, name=data.business_name)
    db.add(business)
    db.flush()
    create_default_categories(db, business.id)
    db.commit()
    return ok(session_payload(user, business), "Akun berhasil dibuat.")


@router.post("/login")
def login(data: LoginIn, request: Request, db: Session = Depends(get_db)):
    email = data.email.lower()
    ip = _client_ip(request)
    check_rate_limit(f"login-ip:{ip}", 40, 900)  # mencegah password spraying dari satu IP
    key = f"login:{ip}:{email}"
    check_rate_limit(key, 8, 900)
    user = db.scalars(select(User).where(User.email == email)).first()
    valid = verify_password(data.password, user.password_hash if user else _dummy_hash())
    if not user or not valid or not user.is_active:
        raise AppError(401, "invalid_credentials", "Email atau kata sandi salah.")
    reset_rate_limit(key)
    business = db.scalars(select(Business).where(Business.owner_id == user.id).order_by(Business.id)).first()
    if not business:
        raise AppError(404, "business_not_found", "Profil usaha belum dibuat.")
    user.last_login_at = datetime.now(timezone.utc).replace(tzinfo=None)
    db.commit()
    return ok(session_payload(user, business), "Berhasil masuk.")


@router.post("/logout")
def logout(user: User = Depends(get_current_user), db: Session = Depends(get_db)):
    user.token_version += 1  # membatalkan semua token lama
    db.commit()
    return ok(message="Anda telah keluar.")


@router.get("/me")
def me(user: User = Depends(get_current_user), business: Business = Depends(get_current_business)):
    return ok({"user": user_dict(user), "business": business_dict(business)})


@router.post("/forgot-password")
def forgot_password(data: ForgotPasswordIn, request: Request, background: BackgroundTasks, db: Session = Depends(get_db)):
    check_rate_limit(f"forgot:{_client_ip(request)}", 5, 900)
    s = get_settings()
    email = data.email.lower()
    user = db.scalars(select(User).where(User.email == email)).first()
    result: dict = {}
    if user and user.is_active:
        token = generate_reset_token()
        db.add(PasswordReset(
            user_id=user.id, token_hash=hash_token(token), requested_ip=_client_ip(request),
            expires_at=(datetime.now(timezone.utc) + timedelta(minutes=s.reset_token_expire_minutes)).replace(tzinfo=None),
        ))
        db.commit()
        reset_url = f"{s.frontend_url.rstrip('/')}/reset-password.php?token={token}"
        background.add_task(send_reset_email, user.email, user.full_name, reset_url, s.reset_token_expire_minutes)
        if not s.smtp_host and not s.is_production and s.expose_dev_reset_link:
            result["dev_reset_url"] = reset_url  # hanya untuk pengujian lokal tanpa SMTP
    # Respons selalu sama agar email terdaftar tidak bisa ditebak.
    return ok(result, "Jika email terdaftar, tautan pemulihan akan dikirim.")


@router.post("/reset-password")
def reset_password(data: ResetPasswordIn, request: Request, db: Session = Depends(get_db)):
    check_rate_limit(f"reset:{_client_ip(request)}", 20, 900)
    now = datetime.now(timezone.utc).replace(tzinfo=None)
    record = db.scalars(select(PasswordReset).where(PasswordReset.token_hash == hash_token(data.token))).first()
    if not record or record.used_at is not None or record.expires_at < now:
        raise AppError(400, "invalid_reset_token", "Tautan pemulihan tidak valid atau sudah kedaluwarsa. Minta tautan baru.")
    user = db.get(User, record.user_id)
    if not user or not user.is_active:
        raise AppError(400, "invalid_reset_token", "Tautan pemulihan tidak valid.")
    user.password_hash = hash_password(data.password)
    user.token_version += 1
    db.execute(update(PasswordReset).where(PasswordReset.user_id == user.id, PasswordReset.used_at.is_(None)).values(used_at=now))
    db.commit()
    return ok(message="Kata sandi berhasil diperbarui.")


@router.get("/reset-password/check")
def check_reset_token(token: str, request: Request, db: Session = Depends(get_db)):
    check_rate_limit(f"reset-check:{_client_ip(request)}", 40, 900)
    now = datetime.now(timezone.utc).replace(tzinfo=None)
    record = db.scalars(select(PasswordReset).where(PasswordReset.token_hash == hash_token(token))).first()
    valid = bool(record and record.used_at is None and record.expires_at >= now)
    return ok({"valid": valid})
