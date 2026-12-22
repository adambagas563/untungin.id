from datetime import date
from decimal import Decimal
from typing import Literal

from pydantic import BaseModel, Field, field_validator, model_validator

from app.schemas.common import Money, PositiveMoney, PositiveQuantity

PaymentMethod = Literal["tunai", "transfer", "qris", "e_wallet", "lainnya"]


class TransactionItemIn(BaseModel):
    product_id: int | None = None
    product_name: str | None = Field(default=None, max_length=150)
    quantity: PositiveQuantity
    unit_price: Money = Decimal("0")

    @model_validator(mode="after")
    def need_name_or_product(self):
        if not self.product_id and not (self.product_name or "").strip():
            raise ValueError("Pilih produk atau isi nama produk.")
        return self


class TransactionIn(BaseModel):
    type: Literal["income", "expense"]
    transaction_date: date
    category_id: int
    description: str = Field(min_length=1, max_length=255)
    amount: PositiveMoney | None = None
    payment_method: PaymentMethod = "tunai"
    notes: str | None = Field(default=None, max_length=1000)
    items: list[TransactionItemIn] = Field(default_factory=list, max_length=30)

    @field_validator("description")
    @classmethod
    def clean_description(cls, v: str) -> str:
        v = " ".join(v.split())
        if not v:
            raise ValueError("Keterangan wajib diisi.")
        return v

    @field_validator("notes")
    @classmethod
    def clean_notes(cls, v: str | None) -> str | None:
        v = (v or "").strip()
        return v or None

    @field_validator("transaction_date")
    @classmethod
    def not_too_far(cls, v: date) -> date:
        if v.year < 2000 or v.year > date.today().year + 1:
            raise ValueError("Tanggal tidak valid.")
        return v
