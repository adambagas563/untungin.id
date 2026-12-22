from pydantic import BaseModel, EmailStr, Field, field_validator

from app.schemas.common import validate_password_strength


class RegisterIn(BaseModel):
    full_name: str = Field(min_length=2, max_length=120)
    business_name: str = Field(min_length=2, max_length=150)
    email: EmailStr
    password: str
    accept_terms: bool

    @field_validator("full_name", "business_name")
    @classmethod
    def strip_text(cls, v: str) -> str:
        v = " ".join(v.split())
        if len(v) < 2:
            raise ValueError("Isi minimal 2 karakter.")
        return v

    @field_validator("password")
    @classmethod
    def password_rule(cls, v: str) -> str:
        return validate_password_strength(v)

    @field_validator("accept_terms")
    @classmethod
    def must_accept(cls, v: bool) -> bool:
        if not v:
            raise ValueError("Anda perlu menyetujui Syarat Penggunaan dan Kebijakan Privasi.")
        return v


class LoginIn(BaseModel):
    email: EmailStr
    password: str = Field(min_length=1, max_length=200)


class ForgotPasswordIn(BaseModel):
    email: EmailStr


class ResetPasswordIn(BaseModel):
    token: str = Field(min_length=20, max_length=200)
    password: str

    @field_validator("password")
    @classmethod
    def password_rule(cls, v: str) -> str:
        return validate_password_strength(v)


class ChangePasswordIn(BaseModel):
    current_password: str = Field(min_length=1, max_length=200)
    new_password: str

    @field_validator("new_password")
    @classmethod
    def password_rule(cls, v: str) -> str:
        return validate_password_strength(v)


class ProfileUpdateIn(BaseModel):
    full_name: str = Field(min_length=2, max_length=120)
    business_name: str = Field(min_length=2, max_length=150)
    business_type: str | None = Field(default=None, max_length=60)
    phone: str | None = Field(default=None, max_length=30)

    @field_validator("full_name", "business_name")
    @classmethod
    def strip_text(cls, v: str) -> str:
        return " ".join(v.split())
