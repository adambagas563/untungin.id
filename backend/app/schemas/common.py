import re
from decimal import Decimal
from typing import Annotated

from pydantic import Field

Money = Annotated[Decimal, Field(ge=0, max_digits=15, decimal_places=2)]
PositiveMoney = Annotated[Decimal, Field(gt=0, max_digits=15, decimal_places=2)]
Quantity = Annotated[Decimal, Field(ge=0, max_digits=15, decimal_places=3)]
PositiveQuantity = Annotated[Decimal, Field(gt=0, max_digits=15, decimal_places=3)]


_COMMON = {"password", "password1", "password123", "12345678", "123456789", "1234567890", "qwerty123", "qwertyuiop",
           "iloveyou1", "admin123", "admin1234", "welcome1", "welcome123", "abc12345", "abcd1234", "indonesia1", "indonesia123",
           "katasandi1", "kata sandi 1", "untungin123", "rahasia1", "rahasia12"}


def validate_password_strength(value: str) -> str:
    if len(value) < 8:
        raise ValueError("Kata sandi minimal 8 karakter.")
    if len(value.encode("utf-8")) > 72:
        raise ValueError("Kata sandi terlalu panjang (maksimal 72 karakter).")
    if not (re.search(r"[A-Za-z]", value) and re.search(r"\d", value)):
        raise ValueError("Kata sandi harus berisi huruf dan angka.")
    if value.lower() in _COMMON or len(set(value)) < 4:
        raise ValueError("Kata sandi terlalu mudah ditebak. Pilih yang lain.")
    return value
