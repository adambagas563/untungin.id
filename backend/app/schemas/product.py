from decimal import Decimal
from typing import Literal

from pydantic import BaseModel, Field, field_validator

from app.schemas.common import Money, PositiveQuantity, Quantity

UNITS = ["buah", "pcs", "kg", "gram", "L", "ml", "pack", "porsi", "gelas", "botol", "lusin", "box", "lembar"]


class ProductBase(BaseModel):
    sku: str = Field(min_length=1, max_length=40)
    name: str = Field(min_length=1, max_length=150)
    product_category: str | None = Field(default=None, max_length=80)
    unit: str = Field(default="buah", min_length=1, max_length=20)
    min_stock: Quantity = Decimal("0")
    cost_price: Money = Decimal("0")
    sell_price: Money = Decimal("0")
    notes: str | None = Field(default=None, max_length=500)

    @field_validator("sku")
    @classmethod
    def clean_sku(cls, v: str) -> str:
        v = v.strip().upper().replace(" ", "-")
        if not v:
            raise ValueError("Kode barang wajib diisi.")
        return v

    @field_validator("name")
    @classmethod
    def clean_name(cls, v: str) -> str:
        v = " ".join(v.split())
        if not v:
            raise ValueError("Nama barang wajib diisi.")
        return v

    @field_validator("notes", "product_category")
    @classmethod
    def blank_to_none(cls, v: str | None) -> str | None:
        v = (v or "").strip()
        return v or None


class ProductCreate(ProductBase):
    stock: Quantity = Decimal("0")


class ProductUpdate(ProductBase):
    pass


class StockMovementIn(BaseModel):
    movement_type: Literal["in", "out", "adjustment"]
    # in/out: jumlah yang masuk/keluar. adjustment: jumlah stok sebenarnya setelah dihitung ulang.
    quantity: Quantity
    notes: str | None = Field(default=None, max_length=255)

    @field_validator("notes")
    @classmethod
    def blank_to_none(cls, v: str | None) -> str | None:
        v = (v or "").strip()
        return v or None
