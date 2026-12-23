"""Konfigurasi aplikasi. Semua rahasia dibaca dari file .env / environment."""
import os
from functools import lru_cache

from pydantic_settings import BaseSettings, SettingsConfigDict

DEFAULT_JWT_SECRET = "GANTI_DENGAN_RAHASIA_ACAK_MINIMAL_32_KARAKTER"


def _make_pymysql_url(url: str) -> str:
    """Pastikan URL MySQL memakai driver pymysql."""
    if url.startswith("mysql://"):
        return url.replace("mysql://", "mysql+pymysql://", 1)
    return url


def _resolve_database_url() -> str:
    """Cari DATABASE_URL dari environment.
    Railway inject beberapa variable; prioritaskan private URL, fallback ke public URL.
    Nilai dari .env akan di-override oleh pydantic-settings saat field database_url dibaca,
    tapi fungsi ini dipanggil untuk menyiapkan default yang sudah benar saat startup.
    """
    for key in ("DATABASE_URL", "MYSQL_PRIVATE_URL", "MYSQL_URL"):
        val = os.environ.get(key, "").strip()
        if val and val not in ("mysql://", "mysql+pymysql://"):
            return _make_pymysql_url(val)
    # Railway individual variables
    host = os.environ.get("MYSQLHOST", "").strip()
    user = os.environ.get("MYSQLUSER", "").strip()
    password = os.environ.get("MYSQLPASSWORD", "").strip()
    database = os.environ.get("MYSQLDATABASE", "").strip()
    port = os.environ.get("MYSQLPORT", "3306").strip()
    if host and user and database:
        return f"mysql+pymysql://{user}:{password}@{host}:{port}/{database}?charset=utf8mb4"
    # Fallback ke public URL kalau private tidak tersedia
    pub = os.environ.get("MYSQL_PUBLIC_URL", "").strip()
    if pub:
        return _make_pymysql_url(pub)
    return "mysql+pymysql://root:@127.0.0.1:3306/untungin_db?charset=utf8mb4"


class Settings(BaseSettings):
    model_config = SettingsConfigDict(env_file=".env", env_file_encoding="utf-8", extra="ignore")

    app_name: str = "Untungin.id API"
    app_env: str = "production"  # aman secara bawaan; set "development" hanya di komputer lokal
    database_url: str = _resolve_database_url()

    @property
    def clean_database_url(self) -> str:
        """Hapus spasi/newline yang mungkin masuk saat copy-paste di Railway dashboard."""
        return "".join(self.database_url.split())

    jwt_secret: str = DEFAULT_JWT_SECRET
    jwt_algorithm: str = "HS256"
    access_token_expire_minutes: int = 480

    frontend_url: str = "http://localhost:8080"
    cors_origins: str = "http://localhost:8080"
    reset_token_expire_minutes: int = 60
    demo_password: str = "Demo12345!"
    expose_dev_reset_link: bool = False   # tampilkan tautan reset di respons API (HANYA lokal, tanpa SMTP)
    trusted_proxies: str = "127.0.0.1,::1"  # alamat yang boleh meneruskan IP klien lewat X-Forwarded-For
    max_body_bytes: int = 1_000_000

    smtp_host: str = ""
    smtp_port: int = 587
    smtp_user: str = ""
    smtp_password: str = ""
    smtp_from: str = "Untungin.id <no-reply@untungin.id>"
    smtp_starttls: bool = True

    # Brevo (Sendinblue) API — prioritas utama saat hosting, tidak butuh SMTP
    brevo_api_key: str = ""
    brevo_sender_email: str = "no-reply@untungin.id"
    brevo_sender_name: str = "Untungin.id"

    anthropic_api_key: str = ""
    anthropic_model: str = "claude-sonnet-4-6"

    @property
    def is_production(self) -> bool:
        return self.app_env.lower() == "production"

    @property
    def cors_origin_list(self) -> list[str]:
        return [o.strip() for o in self.cors_origins.split(",") if o.strip()]

    @property
    def trusted_proxy_list(self) -> list[str]:
        return [o.strip() for o in self.trusted_proxies.split(",") if o.strip()]

    def validate_for_runtime(self) -> None:
        if self.is_production and (self.jwt_secret == DEFAULT_JWT_SECRET or len(self.jwt_secret) < 32):
            raise RuntimeError("JWT_SECRET wajib diganti dengan string acak minimal 32 karakter di mode production.")


@lru_cache
def get_settings() -> Settings:
    return Settings()
