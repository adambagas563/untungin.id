"""Handler error global + header keamanan."""
import logging

from fastapi import FastAPI, Request
from fastapi.exceptions import RequestValidationError
from fastapi.responses import JSONResponse
from starlette.exceptions import HTTPException as StarletteHTTPException

from app.utils.response import AppError

log = logging.getLogger("untungin")


def _body(code: str, message: str, details: list | None = None) -> dict:
    return {"success": False, "error": {"code": code, "message": message, "details": details or []}}


def _clean_msg(msg: str) -> str:
    return msg.replace("Value error, ", "")


def _translate(err: dict) -> str:
    """Pesan validasi bawaan Pydantic -> Bahasa Indonesia."""
    t, ctx, msg = err.get("type", ""), err.get("ctx") or {}, str(err.get("msg", ""))
    if t == "missing":
        return "Wajib diisi."
    if t == "string_too_short":
        return f"Terlalu pendek (minimal {ctx.get('min_length')} karakter)."
    if t == "string_too_long":
        return f"Terlalu panjang (maksimal {ctx.get('max_length')} karakter)."
    if t in ("greater_than", "greater_than_equal", "less_than", "less_than_equal"):
        word = {"greater_than": "lebih dari", "greater_than_equal": "minimal", "less_than": "kurang dari", "less_than_equal": "maksimal"}[t]
        key = {"greater_than": "gt", "greater_than_equal": "ge", "less_than": "lt", "less_than_equal": "le"}[t]
        return f"Nilai harus {word} {ctx.get(key)}."
    if t in ("decimal_parsing", "float_parsing", "int_parsing", "decimal_type", "float_type", "int_type"):
        return "Harus berupa angka."
    if t.startswith("decimal_") or t == "decimal_max_digits":
        return "Angka terlalu besar atau memiliki terlalu banyak desimal."
    if t in ("date_parsing", "date_from_datetime_parsing", "date_type"):
        return "Tanggal tidak valid."
    if t == "literal_error":
        return "Pilihan tidak valid."
    if t == "too_long":
        return "Terlalu banyak item."
    if "email" in msg.lower():
        return "Format email tidak valid."
    return _clean_msg(msg)


def register_error_handlers(app: FastAPI) -> None:
    @app.exception_handler(AppError)
    async def app_error(_: Request, exc: AppError):
        return JSONResponse(status_code=exc.status_code, content=_body(exc.code, exc.message, exc.details))

    @app.exception_handler(RequestValidationError)
    async def validation_error(_: Request, exc: RequestValidationError):
        details = []
        for err in exc.errors():
            loc = [str(p) for p in err.get("loc", []) if p not in ("body", "query", "path")]
            details.append({"field": ".".join(loc), "message": _translate(err)})
        return JSONResponse(status_code=422, content=_body("validation_error", "Data yang dikirim belum valid.", details))

    @app.exception_handler(StarletteHTTPException)
    async def http_error(_: Request, exc: StarletteHTTPException):
        msg = "Endpoint tidak ditemukan." if exc.status_code == 404 else str(exc.detail)
        return JSONResponse(status_code=exc.status_code, content=_body("http_error", msg))

    @app.exception_handler(Exception)
    async def unhandled(_: Request, exc: Exception):
        log.exception("Kesalahan tak terduga: %s", exc)
        return JSONResponse(status_code=500, content=_body("server_error", "Terjadi kesalahan pada server. Coba lagi nanti."))


def register_security_headers(app: FastAPI) -> None:
    from app.config import get_settings

    settings = get_settings()

    @app.middleware("http")
    async def headers(request: Request, call_next):
        length = request.headers.get("content-length")
        if length and length.isdigit() and int(length) > settings.max_body_bytes:
            return JSONResponse(status_code=413, content=_body("payload_too_large", "Data yang dikirim terlalu besar."))
        response = await call_next(request)
        response.headers.setdefault("X-Content-Type-Options", "nosniff")
        response.headers.setdefault("X-Frame-Options", "DENY")
        response.headers.setdefault("Referrer-Policy", "no-referrer")
        response.headers.setdefault("Cache-Control", "no-store")
        response.headers.setdefault("Permissions-Policy", "camera=(), microphone=(), geolocation=()")
        if settings.is_production:  # /docs dimatikan di production, jadi CSP ketat aman
            response.headers.setdefault("Content-Security-Policy", "default-src 'none'; frame-ancestors 'none'")
            response.headers.setdefault("Strict-Transport-Security", "max-age=31536000; includeSubDomains")
        return response
