# Panduan Instalasi

## Prasyarat
MySQL 8 · Python 3.11+ · PHP 8.2+ (ekstensi `curl`, `mbstring`) · Apache/Nginx untuk production.

## 1. Database
```bash
mysql -u root -p < backend/database/schema.sql
mysql -u root -p untungin_db < backend/database/seed.sql   # hanya development
mysql -u root -p -e "CREATE USER 'untungin'@'localhost' IDENTIFIED BY 'GANTI_PASSWORD'; GRANT ALL ON untungin_db.* TO 'untungin'@'localhost'; FLUSH PRIVILEGES;"
```

## 2. Backend
```bash
cd backend
python3 -m venv .venv && source .venv/bin/activate
pip install -r requirements.txt
cp .env.example .env
```
Edit `.env`:
- `DATABASE_URL=mysql+pymysql://untungin:GANTI_PASSWORD@127.0.0.1:3306/untungin_db?charset=utf8mb4`
- `JWT_SECRET` → `python -c "import secrets; print(secrets.token_urlsafe(48))"`
- `FRONTEND_URL` dan `CORS_ORIGINS` → alamat frontend Anda.
- Lokal: `APP_ENV=development` dan `EXPOSE_DEV_RESET_LINK=true`. **Bawaan aplikasi adalah production**, jadi tanpa `.env` akun demo dan tautan reset uji tidak aktif.

Jalankan: `uvicorn main:app --host 127.0.0.1 --port 8000`

Uji: `curl http://127.0.0.1:8000/api/health` → `{"success":true,...}`. Tes otomatis (tanpa MySQL): `pytest -q`.

## 3. Frontend
Mode cepat: `cd frontend && php -S localhost:8080`.

Alamat API diatur lewat variabel lingkungan `UNTUNGIN_API_BASE` atau `frontend/config/app.local.php`
(salin dari `app.local.example.php`). Bawaan: `http://127.0.0.1:8000/api`.

Apache: arahkan `DocumentRoot` ke `frontend/`. Nginx (PHP-FPM): `root /var/www/untungin-id/frontend; index index.php;` dan blokir `/includes/` serta `/config/`.

## 4. Email reset kata sandi
Isi `SMTP_HOST`, `SMTP_PORT`, `SMTP_USER`, `SMTP_PASSWORD`, `SMTP_FROM` di `backend/.env`.
Tanpa SMTP di mode development, tautan reset ditampilkan di halaman "Periksa email" sebagai tautan uji.

## 5. Saran AI (opsional)
Isi `ANTHROPIC_API_KEY` (dan opsional `ANTHROPIC_MODEL`) di `backend/.env`, lalu restart backend.
Tanpa kunci, saran tetap muncul dari analisis berbasis aturan.

## 6. Production (lihat juga docs/SECURITY.md)
- `APP_ENV=production` (menolak `JWT_SECRET` lemah, mematikan `/docs`, tidak membuat akun demo).
- Jalankan uvicorn di belakang reverse proxy HTTPS; jalankan PHP lewat PHP-FPM.
- Backend sebaiknya hanya dapat dijangkau dari server frontend (bind ke 127.0.0.1 atau firewall).
- Jangan impor `seed.sql`. Cadangkan database secara berkala.

## Pemecahan masalah
| Gejala | Penyebab umum |
|---|---|
| "Tidak dapat terhubung ke server aplikasi" | Backend belum jalan / `UNTUNGIN_API_BASE` salah |
| Grafik kosong | CDN Chart.js terblokir; periksa koneksi atau host lokal |
| Login demo gagal | `seed.sql` belum diimpor, atau backend belum pernah dijalankan setelah impor (hash demo diisi saat start) |
| Error 500 saat startup | `DATABASE_URL` salah / database belum dibuat |
