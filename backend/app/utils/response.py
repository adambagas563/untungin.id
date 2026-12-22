"""Format JSON yang konsisten untuk seluruh endpoint."""
from typing import Any


def ok(data: Any = None, message: str | None = None, meta: dict | None = None) -> dict:
    body: dict[str, Any] = {"success": True, "data": data}
    if message:
        body["message"] = message
    if meta:
        body["meta"] = meta
    return body


class AppError(Exception):
    """Kesalahan terkontrol yang dikembalikan sebagai JSON {success:false, error:{...}}."""

    def __init__(self, status_code: int, code: str, message: str, details: list | None = None):
        self.status_code = status_code
        self.code = code
        self.message = message
        self.details = details or []
        super().__init__(message)


def not_found(what: str = "Data") -> AppError:
    return AppError(404, "not_found", f"{what} tidak ditemukan.")
