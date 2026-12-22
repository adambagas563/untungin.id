from datetime import datetime
from decimal import Decimal

from sqlalchemy import Boolean, DateTime, ForeignKey, Index, Numeric, String, UniqueConstraint, func
from sqlalchemy.orm import Mapped, mapped_column

from app.database import Base
from app.models.user import BigInt


class Product(Base):
    __tablename__ = "products"
    __table_args__ = (
        UniqueConstraint("business_id", "sku", name="uq_products_sku"),
        Index("idx_products_name", "business_id", "name"),
    )

    id: Mapped[int] = mapped_column(BigInt, primary_key=True, autoincrement=True)
    business_id: Mapped[int] = mapped_column(BigInt, ForeignKey("businesses.id", ondelete="CASCADE"), index=True)
    sku: Mapped[str] = mapped_column(String(40))
    name: Mapped[str] = mapped_column(String(150))
    product_category: Mapped[str | None] = mapped_column(String(80), nullable=True)
    unit: Mapped[str] = mapped_column(String(20), default="buah")
    stock: Mapped[Decimal] = mapped_column(Numeric(15, 3), default=0)
    min_stock: Mapped[Decimal] = mapped_column(Numeric(15, 3), default=0)
    cost_price: Mapped[Decimal] = mapped_column(Numeric(15, 2), default=0)
    sell_price: Mapped[Decimal] = mapped_column(Numeric(15, 2), default=0)
    notes: Mapped[str | None] = mapped_column(String(500), nullable=True)
    is_active: Mapped[bool] = mapped_column(Boolean, default=True)
    created_at: Mapped[datetime] = mapped_column(DateTime, server_default=func.now())
    updated_at: Mapped[datetime] = mapped_column(DateTime, server_default=func.now(), onupdate=func.now())


class InventoryMovement(Base):
    __tablename__ = "inventory_movements"

    id: Mapped[int] = mapped_column(BigInt, primary_key=True, autoincrement=True)
    business_id: Mapped[int] = mapped_column(BigInt, ForeignKey("businesses.id", ondelete="CASCADE"), index=True)
    product_id: Mapped[int] = mapped_column(BigInt, ForeignKey("products.id", ondelete="CASCADE"), index=True)
    transaction_id: Mapped[int | None] = mapped_column(
        BigInt, ForeignKey("transactions.id", ondelete="SET NULL"), nullable=True, index=True
    )
    movement_type: Mapped[str] = mapped_column(String(12))  # in | out | adjustment
    quantity: Mapped[Decimal] = mapped_column(Numeric(15, 3))
    stock_before: Mapped[Decimal] = mapped_column(Numeric(15, 3))
    stock_after: Mapped[Decimal] = mapped_column(Numeric(15, 3))
    reason: Mapped[str] = mapped_column(String(40), default="manual")
    notes: Mapped[str | None] = mapped_column(String(255), nullable=True)
    created_by: Mapped[int | None] = mapped_column(BigInt, ForeignKey("users.id", ondelete="SET NULL"), nullable=True)
    created_at: Mapped[datetime] = mapped_column(DateTime, server_default=func.now())


class ProductCost(Base):
    __tablename__ = "product_costs"

    id: Mapped[int] = mapped_column(BigInt, primary_key=True, autoincrement=True)
    business_id: Mapped[int] = mapped_column(BigInt, ForeignKey("businesses.id", ondelete="CASCADE"))
    product_id: Mapped[int] = mapped_column(BigInt, ForeignKey("products.id", ondelete="CASCADE"), index=True)
    calculation_id: Mapped[int | None] = mapped_column(
        BigInt, ForeignKey("saved_calculations.id", ondelete="SET NULL"), nullable=True
    )
    cost_type: Mapped[str] = mapped_column(String(20))  # bahan_baku | produksi | kemasan | operasional
    amount: Mapped[Decimal] = mapped_column(Numeric(15, 2))
    created_at: Mapped[datetime] = mapped_column(DateTime, server_default=func.now())
