from decimal import Decimal

from pydantic import BaseModel, Field, field_validator

from app.schemas.common import Money, PositiveQuantity


class CalculatorIn(BaseModel):
    product_name: str = Field(min_length=1, max_length=150)
    raw_material_cost: Money = Decimal("0")
    production_cost: Money = Decimal("0")
    packaging_cost: Money = Decimal("0")
    operational_cost: Money = Decimal("0")
    quantity: PositiveQuantity
    unit: str = Field(default="buah", min_length=1, max_length=20)
    selling_price: Money = Decimal("0")
    target_margin_percent: Decimal = Field(default=Decimal("40"), ge=0, lt=95)
    save: bool = False
    product_id: int | None = None
    apply_to_product: bool = False

    @field_validator("product_name")
    @classmethod
    def clean_name(cls, v: str) -> str:
        v = " ".join(v.split())
        if not v:
            raise ValueError("Nama produk wajib diisi.")
        return v
