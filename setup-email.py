"""
Setup dan test konfigurasi email SMTP Gmail untuk Untungin.id
Jalankan: python setup-email.py
"""
import smtplib, ssl, re, os, sys

ENV_PATH = os.path.join(os.path.dirname(__file__), "backend", ".env")

def read_env():
    env = {}
    with open(ENV_PATH, encoding="utf-8") as f:
        for line in f:
            line = line.strip()
            if line and not line.startswith("#") and "=" in line:
                k, _, v = line.partition("=")
                env[k.strip()] = v.strip()
    return env

def write_env(env: dict):
    lines = []
    with open(ENV_PATH, encoding="utf-8") as f:
        for line in f:
            stripped = line.strip()
            if stripped and not stripped.startswith("#") and "=" in stripped:
                k = stripped.split("=", 1)[0].strip()
                if k in env:
                    lines.append(f"{k}={env[k]}\n")
                    continue
            lines.append(line)
    with open(ENV_PATH, "w", encoding="utf-8") as f:
        f.writelines(lines)

def test_smtp(host, port, user, password, from_addr, to_addr):
    print(f"\n  Menghubungi {host}:{port}...", end=" ", flush=True)
    try:
        ctx = ssl.create_default_context()
        with smtplib.SMTP(host, port, timeout=15) as s:
            s.ehlo()
            s.starttls(context=ctx)
            s.login(user, password)
            # Kirim email test
            msg = f"""From: {from_addr}
To: {to_addr}
Subject: =?UTF-8?b?{__import__('base64').b64encode('✅ Untungin.id — Email berhasil dikonfigurasi!'.encode()).decode()}?=
MIME-Version: 1.0
Content-Type: text/html; charset=utf-8

<!DOCTYPE html>
<html><body style="font-family:Arial,sans-serif;max-width:480px;margin:40px auto;color:#0f172a">
  <div style="background:#f0fdf4;border:2px solid #bbf7d0;border-radius:14px;padding:28px;text-align:center">
    <div style="font-size:40px;margin-bottom:12px">✅</div>
    <h2 style="margin:0 0 8px;color:#14532d">Email berhasil!</h2>
    <p style="color:#166534;margin:0">Konfigurasi SMTP Untungin.id berjalan dengan baik.<br>Fitur lupa kata sandi sudah aktif.</p>
  </div>
  <p style="font-size:12px;color:#94a3b8;text-align:center;margin-top:16px">Dikirim dari Untungin.id · Setup Test</p>
</body></html>
"""
            s.sendmail(user, to_addr, msg.encode("utf-8"))
        print("✅ Berhasil!")
        return True
    except smtplib.SMTPAuthenticationError:
        print("❌ Gagal — App Password salah atau 2FA belum aktif")
        return False
    except Exception as e:
        print(f"❌ Gagal — {e}")
        return False

print("=" * 55)
print("  Setup Email SMTP — Untungin.id")
print("=" * 55)

env = read_env()
current_user = env.get("SMTP_USER", "")
already_set = current_user and "@" in current_user and "GANTI" not in current_user

if already_set:
    print(f"\n  Email saat ini: {current_user}")
    ganti = input("  Ganti? (y/n): ").strip().lower()
    if ganti != "y":
        email = current_user
        password = env.get("SMTP_PASSWORD", "")
    else:
        already_set = False

if not already_set:
    print("\n  Langkah 1 — Aktifkan 2-Step Verification Gmail:")
    print("  → https://myaccount.google.com/security")
    print("\n  Langkah 2 — Buat App Password:")
    print("  → https://myaccount.google.com/apppasswords")
    print("    Pilih: Mail > Windows Computer > Generate")
    print()
    email = input("  Masukkan email Gmail Anda: ").strip()
    password = input("  Masukkan App Password (16 digit, boleh pakai spasi): ").strip().replace(" ", "")

print(f"\n  Mengirim email test ke: {email}")
ok = test_smtp("smtp.gmail.com", 587, email, password, f"Untungin.id <{email}>", email)

if ok:
    # Simpan ke .env
    env["SMTP_HOST"]     = "smtp.gmail.com"
    env["SMTP_PORT"]     = "587"
    env["SMTP_USER"]     = email
    env["SMTP_PASSWORD"] = password
    env["SMTP_FROM"]     = f"Untungin.id <{email}>"
    env["SMTP_STARTTLS"] = "true"
    write_env(env)
    print("\n  ✅ Konfigurasi disimpan ke backend/.env")
    print("  ✅ Email test dikirim ke kotak masuk Anda")
    print("\n  Sekarang restart backend:")
    print("  Stop-Process -Name python -Force")
    print('  Start-Process python -ArgumentList "-m","uvicorn","main:app","--host","127.0.0.1","--port","8000" -WorkingDirectory "D:\\pekerjan\\untungin-id\\backend" -WindowStyle Hidden')
else:
    print("\n  ❌ Konfigurasi TIDAK disimpan karena test gagal.")
    print("\n  Pastikan:")
    print("  1. 2-Step Verification Gmail sudah aktif")
    print("  2. App Password dibuat dari halaman yang benar")
    print("  3. App Password diketik persis (16 huruf, tanpa spasi)")
    print("  4. Bukan password Gmail biasa")

print()
