"""Pembatas percobaan sederhana (in-memory) untuk login & lupa kata sandi.
Untuk deployment multi-proses, ganti dengan Redis atau pembatas di level gateway."""
import threading
import time
from collections import defaultdict, deque

from app.utils.response import AppError

_lock = threading.Lock()
_hits: dict[str, deque] = defaultdict(deque)


def check_rate_limit(key: str, limit: int, window_seconds: int) -> None:
    now = time.monotonic()
    with _lock:
        q = _hits[key]
        while q and now - q[0] > window_seconds:
            q.popleft()
        if len(q) >= limit:
            wait = int(window_seconds - (now - q[0])) + 1
            raise AppError(429, "too_many_requests", f"Terlalu banyak percobaan. Coba lagi dalam {wait} detik.")
        q.append(now)


def reset_rate_limit(key: str) -> None:
    with _lock:
        _hits.pop(key, None)
