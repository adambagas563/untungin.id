from datetime import datetime
from decimal import Decimal

from sqlalchemy import JSON, Boolean, DateTime, ForeignKey, Integer, Numeric, String, Text, func
from sqlalchemy.orm import Mapped, mapped_column

from app.database import Base
from app.models.user import BigInt


class SavedCalculation(Base):
    __tablename__ = "saved_calculations"

    id: Mapped[int] = mapped_column(BigInt, primary_key=True, autoincrement=True)
    business_id: Mapped[int] = mapped_column(BigInt, ForeignKey("businesses.id", ondelete="CASCADE"), index=True)
    product_id: Mapped[int | None] = mapped_column(BigInt, ForeignKey("products.id", ondelete="SET NULL"), nullable=True)
    product_name: Mapped[str] = mapped_column(String(150))
    raw_material_cost: Mapped[Decimal] = mapped_column(Numeric(15, 2), default=0)
    production_cost: Mapped[Decimal] = mapped_column(Numeric(15, 2), default=0)
    packaging_cost: Mapped[Decimal] = mapped_column(Numeric(15, 2), default=0)
    operational_cost: Mapped[Decimal] = mapped_column(Numeric(15, 2), default=0)
    quantity: Mapped[Decimal] = mapped_column(Numeric(15, 3))
    unit: Mapped[str] = mapped_column(String(20), default="buah")
    selling_price: Mapped[Decimal] = mapped_column(Numeric(15, 2), default=0)
    target_margin_percent: Mapped[Decimal] = mapped_column(Numeric(6, 2), default=40)
    total_cost: Mapped[Decimal] = mapped_column(Numeric(15, 2))
    hpp_per_unit: Mapped[Decimal] = mapped_column(Numeric(15, 2))
    profit_per_unit: Mapped[Decimal] = mapped_column(Numeric(15, 2))
    margin_percent: Mapped[Decimal] = mapped_column(Numeric(8, 2))
    recommended_price: Mapped[Decimal] = mapped_column(Numeric(15, 2))
    revenue: Mapped[Decimal] = mapped_column(Numeric(15, 2))
    gross_profit: Mapped[Decimal] = mapped_column(Numeric(15, 2))
    created_at: Mapped[datetime] = mapped_column(DateTime, server_default=func.now())


class AIRecommendation(Base):
    __tablename__ = "ai_recommendations"

    id: Mapped[int] = mapped_column(BigInt, primary_key=True, autoincrement=True)
    business_id: Mapped[int] = mapped_column(BigInt, ForeignKey("businesses.id", ondelete="CASCADE"), index=True)
    category: Mapped[str] = mapped_column(String(30), default="umum")
    priority: Mapped[int] = mapped_column(Integer, default=3)
    title: Mapped[str] = mapped_column(String(200))
    body: Mapped[str] = mapped_column(Text)
    action_label: Mapped[str | None] = mapped_column(String(60), nullable=True)
    action_url: Mapped[str | None] = mapped_column(String(120), nullable=True)
    source: Mapped[str] = mapped_column(String(10), default="rules")
    data_snapshot: Mapped[dict | None] = mapped_column(JSON, nullable=True)
    is_dismissed: Mapped[bool] = mapped_column(Boolean, default=False)
    created_at: Mapped[datetime] = mapped_column(DateTime, server_default=func.now())
