"""Dependensi autentikasi: memuat pengguna dari JWT dan usahanya.
Setiap query data harus memakai business.id dari sini agar data antar pengguna terisolasi."""
from fastapi import Depends
from fastapi.security import HTTPAuthorizationCredentials, HTTPBearer
from sqlalchemy import select
from sqlalchemy.orm import Session

from app.database import get_db
from app.models import Business, User
from app.utils.response import AppError
from app.utils.security import decode_access_token

bearer = HTTPBearer(auto_error=False)


def get_current_user(
    creds: HTTPAuthorizationCredentials | None = Depends(bearer), db: Session = Depends(get_db)
) -> User:
    if creds is None:
        raise AppError(401, "unauthenticated", "Silakan masuk terlebih dahulu.")
    payload = decode_access_token(creds.credentials)
    if not payload:
        raise AppError(401, "invalid_token", "Sesi tidak valid atau sudah berakhir. Silakan masuk lagi.")
    try:
        user_id = int(payload["sub"])
    except (KeyError, ValueError):
        raise AppError(401, "invalid_token", "Sesi tidak valid.")
    user = db.get(User, user_id)
    if not user or not user.is_active or user.token_version != payload.get("ver"):
        raise AppError(401, "invalid_token", "Sesi tidak valid atau sudah berakhir. Silakan masuk lagi.")
    return user


def get_current_business(user: User = Depends(get_current_user), db: Session = Depends(get_db)) -> Business:
    business = db.scalars(select(Business).where(Business.owner_id == user.id).order_by(Business.id)).first()
    if not business:
        raise AppError(404, "business_not_found", "Profil usaha belum dibuat.")
    return business
