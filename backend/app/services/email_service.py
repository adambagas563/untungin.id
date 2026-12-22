"""
Pengiriman email dengan dua strategi:
  1. Brevo API  — prioritas utama, cocok untuk hosting (tidak butuh port SMTP terbuka)
  2. SMTP       — fallback, untuk server yang mendukung koneksi SMTP keluar
"""
import logging
import smtplib
import ssl
from email.mime.multipart import MIMEMultipart
from email.mime.text import MIMEText

from app.config import get_settings

log = logging.getLogger("untungin.email")


# ---------------------------------------------------------------------------
# Brevo (Sendinblue) via REST API
# ---------------------------------------------------------------------------

def _send_via_brevo(to: str, subject: str, text: str, html: str | None) -> bool:
    """Kirim email lewat Brevo Transactional Email API v3."""
    import json
    import urllib.request
    s = get_settings()

    payload = {
        "sender": {"name": s.brevo_sender_name, "email": s.brevo_sender_email},
        "to": [{"email": to}],
        "subject": subject,
        "textContent": text,
    }
    if html:
        payload["htmlContent"] = html

    data = json.dumps(payload).encode("utf-8")
    req = urllib.request.Request(
        "https://api.brevo.com/v3/smtp/email",
        data=data,
        headers={
            "api-key": s.brevo_api_key,
            "Content-Type": "application/json",
            "Accept": "application/json",
        },
        method="POST",
    )
    try:
        with urllib.request.urlopen(req, timeout=20) as resp:
            status = resp.status
        if status in (200, 201):
            log.info("Email terkirim via Brevo ke %s — %s", to, subject)
            return True
        log.error("Brevo API mengembalikan status %s untuk %s", status, to)
        return False
    except Exception as e:
        log.error("Brevo API gagal untuk %s: %s", to, e)
        return False


# ---------------------------------------------------------------------------
# SMTP (fallback)
# ---------------------------------------------------------------------------

def _build_message(from_addr: str, to: str, subject: str, text: str, html: str | None) -> MIMEMultipart:
    msg = MIMEMultipart("alternative")
    msg["From"]     = from_addr
    msg["To"]       = to
    msg["Subject"]  = subject
    msg["X-Mailer"] = "Untungin.id"
    msg.attach(MIMEText(text, "plain", "utf-8"))
    if html:
        msg.attach(MIMEText(html, "html", "utf-8"))
    return msg


def _send_via_smtp(to: str, subject: str, text: str, html: str | None) -> bool:
    s = get_settings()
    if not s.smtp_host or "GANTI_DENGAN" in s.smtp_host or "GANTI_DENGAN" in s.smtp_user:
        log.warning("SMTP belum dikonfigurasi. Email ke %s tidak terkirim.\nIsi:\n%s", to, text)
        return False

    msg = _build_message(s.smtp_from, to, subject, text, html)
    ctx = ssl.create_default_context()

    # Strategi 1: STARTTLS port 587
    try:
        with smtplib.SMTP(s.smtp_host, s.smtp_port, timeout=20) as smtp:
            smtp.ehlo()
            if s.smtp_starttls:
                smtp.starttls(context=ctx)
                smtp.ehlo()
            if s.smtp_user:
                smtp.login(s.smtp_user, s.smtp_password)
            smtp.send_message(msg)
        log.info("Email terkirim via SMTP ke %s — %s", to, subject)
        return True
    except smtplib.SMTPNotSupportedError:
        pass
    except smtplib.SMTPAuthenticationError as e:
        log.error("SMTP auth gagal untuk %s: %s", s.smtp_user, e)
        return False
    except Exception as e:
        log.warning("SMTP strategi 1 gagal (%s), coba SSL port 465: %s", s.smtp_host, e)

    # Strategi 2: SSL port 465
    try:
        with smtplib.SMTP_SSL(s.smtp_host, 465, context=ctx, timeout=20) as smtp:
            smtp.ehlo()
            if s.smtp_user:
                smtp.login(s.smtp_user, s.smtp_password)
            smtp.send_message(msg)
        log.info("Email terkirim via SMTP SSL ke %s — %s", to, subject)
        return True
    except Exception as e:
        log.error("Gagal mengirim email ke %s: %s", to, e)
        return False


# ---------------------------------------------------------------------------
# Fungsi utama — otomatis pilih Brevo atau SMTP
# ---------------------------------------------------------------------------

def send_email(to: str, subject: str, text: str, html: str | None = None) -> bool:
    s = get_settings()
    if s.brevo_api_key and "GANTI" not in s.brevo_api_key:
        return _send_via_brevo(to, subject, text, html)
    return _send_via_smtp(to, subject, text, html)


# ---------------------------------------------------------------------------
# Template email reset kata sandi
# ---------------------------------------------------------------------------

def send_reset_email(to: str, name: str, reset_url: str, minutes: int) -> bool:
    subject = "Atur ulang kata sandi Untungin.id"

    text = (
        f"Halo {name},\n\n"
        f"Buka tautan berikut dalam {minutes} menit:\n{reset_url}\n\n"
        "Jika tidak meminta ini, abaikan email ini.\n\nTim Untungin.id"
    )

    import datetime
    year = datetime.date.today().year

    html = f"""<!DOCTYPE html>
<html lang="id">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"></head>
<body style="margin:0;padding:0;background:#f0f4f0;font-family:Arial,'Helvetica Neue',sans-serif">
<table width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#f0f4f0;padding:40px 16px">
<tr><td align="center">
<table width="560" cellpadding="0" cellspacing="0" border="0" style="max-width:560px;width:100%">

  <!-- HEADER LOGO -->
  <tr><td align="center" style="padding-bottom:28px">
    <table cellpadding="0" cellspacing="0" border="0">
      <tr>
        <td style="background:#0d2a18;border-radius:14px;padding:14px 28px;text-align:center">
          <span style="font-size:24px;font-weight:900;color:#ffffff;font-family:Arial">Untungin</span><span style="font-size:24px;font-weight:900;color:#4ade80;font-family:Arial">.id</span>
        </td>
      </tr>
    </table>
  </td></tr>

  <!-- CARD -->
  <tr><td style="background:#ffffff;border-radius:18px;padding:40px 36px;box-shadow:0 4px 24px rgba(0,0,0,0.08)">

    <!-- Ikon -->
    <table width="100%" cellpadding="0" cellspacing="0" border="0">
      <tr><td align="center" style="padding-bottom:24px">
        <table cellpadding="0" cellspacing="0" border="0">
          <tr><td style="background:#f0fdf4;border-radius:50%;width:68px;height:68px;text-align:center;vertical-align:middle;font-size:34px;line-height:68px">
            &#128273;
          </td></tr>
        </table>
      </td></tr>
    </table>

    <!-- Judul -->
    <h1 style="margin:0 0 10px;font-size:24px;font-weight:800;color:#0d1f10;text-align:center;font-family:Arial">
      Atur Ulang Kata Sandi
    </h1>
    <p style="margin:0 0 28px;font-size:15px;color:#5b7b65;text-align:center;line-height:1.65;font-family:Arial">
      Halo <strong style="color:#0d1f10">{name}</strong>,<br>
      kami menerima permintaan reset kata sandi untuk akun Anda.
    </p>

    <!-- Tombol CTA -->
    <table width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-bottom:28px">
      <tr><td align="center">
        <a href="{reset_url}"
           style="display:inline-block;background:#16a34a;color:#ffffff;font-size:16px;font-weight:700;text-decoration:none;padding:15px 36px;border-radius:12px;font-family:Arial;letter-spacing:-0.2px">
          Buat Kata Sandi Baru &rarr;
        </a>
      </td></tr>
    </table>

    <!-- Warning waktu -->
    <table width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-bottom:24px">
      <tr><td style="background:#fffbeb;border:1.5px solid #fde68a;border-radius:10px;padding:14px 18px;text-align:center">
        <span style="font-size:14px;color:#92400e;font-family:Arial">
          &#9201; Tautan berlaku <strong>{minutes} menit</strong>. Segera buka sebelum kedaluwarsa.
        </span>
      </td></tr>
    </table>

    <!-- URL teks -->
    <p style="margin:0 0 6px;font-size:12px;color:#9db0a0;text-align:center;font-family:Arial">
      Tombol tidak berfungsi? Salin tautan ini:
    </p>
    <table width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-bottom:28px">
      <tr><td style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:12px 16px">
        <p style="margin:0;font-size:11px;color:#64748b;word-break:break-all;text-align:center;font-family:Arial">
          {reset_url}
        </p>
      </td></tr>
    </table>

    <!-- Divider -->
    <table width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-bottom:20px">
      <tr><td style="border-top:1px solid #e8ede8;font-size:0">&nbsp;</td></tr>
    </table>

    <!-- Disclaimer -->
    <p style="margin:0;font-size:13px;color:#9db0a0;text-align:center;line-height:1.6;font-family:Arial">
      Jika Anda tidak meminta reset kata sandi,<br>
      abaikan email ini &mdash; kata sandi tidak akan berubah.
    </p>

  </td></tr>

  <!-- FOOTER -->
  <tr><td style="padding:24px 0;text-align:center">
    <p style="margin:0;font-size:12px;color:#9db0a0;font-family:Arial">
      &copy; {year} Untungin.id &middot; Untuk UMKM Indonesia
    </p>
  </td></tr>

</table>
</td></tr>
</table>
</body>
</html>"""

    return send_email(to, subject, text, html)
