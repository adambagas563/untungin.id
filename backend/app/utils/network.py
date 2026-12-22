"""Alamat IP klien yang benar. Frontend PHP memanggil API dari server yang sama, sehingga tanpa ini
semua pengguna tampak berasal dari satu IP dan pembatas percobaan akan memblokir semua orang sekaligus."""
import ipaddress

from fastapi import Request

from app.config import get_settings


def client_ip(request: Request) -> str:
    peer = request.client.host if request.client else "unknown"
    if peer in get_settings().trusted_proxy_list:
        forwarded = request.headers.get("x-forwarded-for", "").split(",")[0].strip()
        if forwarded:
            try:
                return str(ipaddress.ip_address(forwarded))
            except ValueError:
                pass
    return peer
