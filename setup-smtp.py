# -*- coding: utf-8 -*-
import sys, io, smtplib, ssl, os, socket

sys.stdout = io.TextIOWrapper(sys.stdout.buffer, encoding="utf-8", errors="replace")
sys.stderr = io.TextIOWrapper(sys.stderr.buffer, encoding="utf-8", errors="replace")

ENV = os.path.join(os.path.dirname(os.path.abspath(__file__)), "backend", ".env")

PROVIDERS = {
    "1": ("Gmail",              "smtp.gmail.com",          587),
    "2": ("Mailtrap (testing)", "sandbox.smtp.mailtrap.io", 2525),
    "3": ("Brevo",              "smtp-relay.brevo.com",     587),
}

def update_env(pairs):
    lines = open(ENV, encoding="utf-8").readlines()
    out, replaced = [], set()
    for line in lines:
        key = line.split("=", 1)[0].strip()
        if key in pairs:
            out.append(f"{key}={pairs[key]}\n")
            replaced.add(key)
        else:
            out.append(line)
    for k, v in pairs.items():
        if k not in replaced:
            out.append(f"{k}={v}\n")
    open(ENV, "w", encoding="utf-8").writelines(out)

def send_test(host, port, user, password, to):
    ctx = ssl.create_default_context()
    with smtplib.SMTP(host, port, timeout=20) as s:
        s.ehlo(); s.starttls(context=ctx); s.ehlo()
        s.login(user, password)
        msg = (
            f"From: Untungin.id <{user}>\r\n"
            f"To: {to}\r\n"
            f"Subject: Test Email Untungin.id Berhasil!\r\n"
            f"MIME-Version: 1.0\r\n"
            f"Content-Type: text/html; charset=utf-8\r\n\r\n"
            f"<h2>Email berhasil!</h2><p>Konfigurasi SMTP Untungin.id berjalan. "
            f"Fitur lupa kata sandi sudah aktif.</p>"
        ).encode("utf-8")
        s.sendmail(user, to, msg)

print("\n=== Setup Email SMTP - Untungin.id ===\n")

# Cek konektivitas
print("Memeriksa koneksi provider...")
reachable = []
for pid, (name, host, port) in PROVIDERS.items():
    try:
        s = socket.create_connection((host, port), timeout=5); s.close()
        print(f"  OK [{pid}] {name} ({host}:{port})")
        reachable.append(pid)
    except:
        print(f"  XX [{pid}] {name} - tidak dapat dijangkau")

if not reachable:
    print("\nSemua provider tidak bisa dijangkau. Cek koneksi internet.")
    sys.exit(1)

print()
choice = input(f"Pilih provider [{'/'.join(reachable)}]: ").strip()
if choice not in reachable:
    choice = reachable[0]

name, host, port = PROVIDERS[choice]
print(f"\nProvider: {name} ({host}:{port})")

if choice == "1":
    print("Butuh App Password Gmail (bukan password biasa)")
    print("Buat di: https://myaccount.google.com/apppasswords")
elif choice == "2":
    print("Ambil kredensial dari: Mailtrap > Email Testing > My Inbox > SMTP Settings")
elif choice == "3":
    print("Ambil kredensial dari: Brevo dashboard > SMTP & API")

print()
user     = input("Email/Username SMTP: ").strip()
password = input("Password/App Password: ").strip().replace(" ", "")
to_test  = input(f"Kirim test ke (kosongkan = {user}): ").strip() or user

print(f"\nMengirim email test ke {to_test}...", end=" ", flush=True)
try:
    send_test(host, port, user, password, to_test)
    print("BERHASIL!\n")
    update_env({
        "SMTP_HOST":     host,
        "SMTP_PORT":     str(port),
        "SMTP_USER":     user,
        "SMTP_PASSWORD": password,
        "SMTP_FROM":     f"Untungin.id <{user}>",
        "SMTP_STARTTLS": "true",
    })
    print("Konfigurasi disimpan ke backend/.env")
    print("Email test dikirim - cek kotak masuk Anda\n")
    print("Restart backend supaya config terbaca:")
    print("  cd backend")
    print("  python -m uvicorn main:app --host 127.0.0.1 --port 8000")
except smtplib.SMTPAuthenticationError:
    print("GAGAL - Autentikasi ditolak\n")
    if choice == "1":
        print("Pastikan:")
        print("  1. Aktifkan 2-Step Verification di Gmail")
        print("  2. Buat App Password baru (bukan password Gmail biasa)")
        print("  3. Ketik 16 karakter App Password tanpa spasi")
    else:
        print("Username atau password salah, cek kembali di dashboard provider.")
except Exception as e:
    print(f"GAGAL - {e}\n")
