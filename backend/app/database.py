"""Koneksi database MySQL melalui SQLAlchemy."""
from collections.abc import Generator

from sqlalchemy import create_engine
from sqlalchemy.orm import DeclarativeBase, Session, sessionmaker
from sqlalchemy.pool import StaticPool

from app.config import get_settings


class Base(DeclarativeBase):
    pass


_settings = get_settings()
# Gunakan clean_database_url untuk menghapus spasi/newline yang mungkin masuk via Railway env var
_database_url = _settings.clean_database_url
_connect_args = {"check_same_thread": False} if _database_url.startswith("sqlite") else {}
_extra = {"poolclass": StaticPool} if _database_url in ("sqlite://", "sqlite:///:memory:") else {}
engine = create_engine(
    _database_url,
    pool_pre_ping=True,
    connect_args=_connect_args,
    **_extra,
)
SessionLocal = sessionmaker(bind=engine, autoflush=False, expire_on_commit=False)


def get_db() -> Generator[Session, None, None]:
    with SessionLocal() as db:
        try:
            yield db
        except Exception:
            db.rollback()
            raise
