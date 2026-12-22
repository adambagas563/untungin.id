import math
from decimal import Decimal

from sqlalchemy.orm import Session

from app.models import Business, ProductCost, SavedCalculation
from app.schemas.calculator import CalculatorIn
from app.services.inventory_service import get_product
from app.utils.formatting import num, q2


def calculate(data: CalculatorIn) -> dict:
    """HPP = total biaya / jumlah produk; laba = harga jual - HPP; margin = laba / harga jual x 100%."""
    total_cost = q2(data.raw_material_cost + data.production_cost + data.packaging_cost + data.operational_cost)
    qty = Decimal(data.quantity)
    hpp = q2(total_cost / qty)
    price = Decimal(data.selling_price)
    profit = q2(price - hpp)
    margin = q2(profit / price * 100) if price > 0 else Decimal("0.00")
    target = Decimal(data.target_margin_percent)
    raw_rec = hpp / (Decimal(1) - target / 100)
    recommended = Decimal(math.ceil(raw_rec / 100) * 100) if hpp > 0 else Decimal(0)  # dibulatkan ke atas per Rp100
    revenue = q2(price * qty)
    return {
        "product_name": data.product_name, "unit": data.unit, "quantity": num(qty),
        "total_cost": num(total_cost), "hpp_per_unit": num(hpp), "selling_price": num(price),
        "profit_per_unit": num(profit), "margin_percent": num(margin),
        "target_margin_percent": num(target), "recommended_price": num(recommended),
        "revenue": num(revenue), "gross_profit": num(q2(revenue - total_cost)),
        "has_price": price > 0, "is_loss": price > 0 and profit < 0,
        "breakdown": {
            "raw_material_cost": num(data.raw_material_cost), "production_cost": num(data.production_cost),
            "packaging_cost": num(data.packaging_cost), "operational_cost": num(data.operational_cost),
        },
    }


def save_calculation(db: Session, business: Business, data: CalculatorIn, result: dict) -> SavedCalculation:
    product = get_product(db, business.id, data.product_id, lock=True) if data.product_id else None
    row = SavedCalculation(
        business_id=business.id, product_id=product.id if product else None, product_name=data.product_name,
        raw_material_cost=data.raw_material_cost, production_cost=data.production_cost,
        packaging_cost=data.packaging_cost, operational_cost=data.operational_cost,
        quantity=data.quantity, unit=data.unit, selling_price=data.selling_price,
        target_margin_percent=data.target_margin_percent, total_cost=result["total_cost"],
        hpp_per_unit=result["hpp_per_unit"], profit_per_unit=result["profit_per_unit"],
        margin_percent=result["margin_percent"], recommended_price=result["recommended_price"],
        revenue=result["revenue"], gross_profit=result["gross_profit"],
    )
    db.add(row)
    db.flush()
    if product is not None:
        qty = Decimal(data.quantity)
        for ctype, amount in (("bahan_baku", data.raw_material_cost), ("produksi", data.production_cost),
                              ("kemasan", data.packaging_cost), ("operasional", data.operational_cost)):
            db.add(ProductCost(business_id=business.id, product_id=product.id, calculation_id=row.id,
                               cost_type=ctype, amount=q2(Decimal(amount) / qty)))
        if data.apply_to_product:
            product.cost_price = Decimal(str(result["hpp_per_unit"]))
            if data.selling_price > 0:
                product.sell_price = data.selling_price
    db.commit()
    db.refresh(row)
    return row


def calc_to_dict(c: SavedCalculation) -> dict:
    return {
        "id": c.id, "product_id": c.product_id, "product_name": c.product_name, "unit": c.unit,
        "raw_material_cost": num(c.raw_material_cost), "production_cost": num(c.production_cost),
        "packaging_cost": num(c.packaging_cost), "operational_cost": num(c.operational_cost),
        "quantity": num(c.quantity), "selling_price": num(c.selling_price),
        "target_margin_percent": num(c.target_margin_percent), "total_cost": num(c.total_cost),
        "hpp_per_unit": num(c.hpp_per_unit), "profit_per_unit": num(c.profit_per_unit),
        "margin_percent": num(c.margin_percent), "recommended_price": num(c.recommended_price),
        "revenue": num(c.revenue), "gross_profit": num(c.gross_profit),
        "created_at": c.created_at.isoformat() if c.created_at else None,
    }
