from fastapi import APIRouter, Depends
from sqlalchemy.orm import Session

from app.database import get_db
from app.middleware.auth import get_current_business, get_current_user
from app.models import Business, User
from app.routers.auth import business_dict, session_payload, user_dict
from app.schemas.auth import ChangePasswordIn, ProfileUpdateIn
from app.utils.response import AppError, ok
from app.utils.security import hash_password, verify_password

router = APIRouter(prefix="/api/profile", tags=["Profil"])


@router.get("")
def get_profile(user: User = Depends(get_current_user), business: Business = Depends(get_current_business)):
    return ok({"user": user_dict(user), "business": business_dict(business)})


@router.put("")
def update_profile(
    data: ProfileUpdateIn, user: User = Depends(get_current_user),
    business: Business = Depends(get_current_business), db: Session = Depends(get_db),
):
    user.full_name = data.full_name
    business.name = data.business_name
    business.business_type = (data.business_type or "").strip() or None
    business.phone = (data.phone or "").strip() or None
    db.commit()
    return ok({"user": user_dict(user), "business": business_dict(business)}, "Profil diperbarui.")


@router.post("/password")
def change_password(
    data: ChangePasswordIn, user: User = Depends(get_current_user),
    business: Business = Depends(get_current_business), db: Session = Depends(get_db),
):
    if not verify_password(data.current_password, user.password_hash):
        raise AppError(422, "validation_error", "Kata sandi saat ini salah.",
                       [{"field": "current_password", "message": "Kata sandi saat ini salah."}])
    user.password_hash = hash_password(data.new_password)
    user.token_version += 1
    db.commit()
    return ok(session_payload(user, business), "Kata sandi diperbarui.")
