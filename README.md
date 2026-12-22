# Untungin.id

Platform SaaS untuk UMKM Indonesia: catat transaksi, hitung HPP/laba, kelola stok, buat laporan, dan tinjau saran usaha.

| Lapisan | Teknologi | Folder |
|---|---|---|
| Frontend | PHP 8.2+, HTML5, CSS3, JavaScript, Chart.js | `frontend/` |
| Backend | Python 3.11+, FastAPI, Pydantic, SQLAlchemy, JWT | `backend/` |
| Database | MySQL 8 (SQL murni) | `backend/database/` |

Frontend PHP **tidak** mengakses database; ia memanggil REST API Python. Token login disimpan di sesi PHP (sisi server), bukan di JavaScript browser.

## Mulai cepat (lokal)

```bash
# 1. Database
mysql -u root -p < backend/database/schema.sql
mysql -u root -p untungin_db < backend/database/seed.sql        # opsional: data demo
mysql -u root -p -e "CREATE USER 'untungin'@'localhost' IDENTIFIED BY 'GANTI_PASSWORD'; GRANT ALL ON untungin_db.* TO 'untungin'@'localhost';"

# 2. Backend
cd backend
python3 -m venv .venv && source .venv/bin/activate        # Windows: .venv\Scripts\activate
pip install -r requirements.txt
cp .env.example .env     # lalu isi DATABASE_URL dan JWT_SECRET
uvicorn main:app --host 127.0.0.1 --port 8000
#   Dokumentasi interaktif (mode development): http://127.0.0.1:8000/docs

# 3. Frontend (terminal lain; butuh PHP 8.2+ dengan ekstensi curl)
cd frontend
php -S localhost:8080
#   Buka http://localhost:8080
```

Akun demo (jika `seed.sql` diimpor): **demo@untungin.id** / **Demo12345!** (ubah lewat `DEMO_PASSWORD`).

Panduan lengkap: [`docs/INSTALLATION.md`](docs/INSTALLATION.md) · Referensi endpoint: [`docs/API_DOCUMENTATION.md`](docs/API_DOCUMENTATION.md)

## Fitur
- **Autentikasi**: daftar, masuk, keluar, lupa & reset kata sandi (token sekali pakai, kedaluwarsa 60 menit), ubah kata sandi, bcrypt, pembatas percobaan login.
- **Ringkasan**: omzet, pengeluaran, laba, margin, perbandingan periode, tren, produk terlaris, transaksi terbaru, stok menipis.
- **Transaksi**: tambah/ubah/hapus, cari, filter jenis & tanggal, kategori, metode pembayaran, produk terjual/dibeli yang otomatis menyesuaikan stok.
- **Hitung laba/HPP**: total modal, HPP, laba & margin per produk, rekomendasi harga jual, simpan & muat ulang riwayat, terapkan ke harga modal barang.
- **Inventaris**: tambah/ubah/hapus barang, stok masuk/keluar/hitung ulang, riwayat stok, status aman/menipis/habis, pencarian.
- **Laporan**: harian, mingguan, bulanan, tahunan; grafik, kategori, produk; ekspor **PDF** dan **Excel**.
- **Saran AI**: lihat bagian berikut.
- Tampilan desktop dan seluler (sidebar ↔ navigasi bawah), Bahasa Indonesia, format Rupiah.

## Saran AI: apa yang sebenarnya terjadi
- Saran **selalu** dihitung dari data akun Anda di database (stok, transaksi, harga). Angkanya tidak dikarang.
  Tanpa kunci API, ini adalah **analisis berbasis aturan** dan halaman menyebutkannya.
- Jika `ANTHROPIC_API_KEY` diisi di `backend/.env`, backend juga meminta model bahasa menulis ringkasan dari fakta yang sama
  (`app/services/ai_service.py → llm_narrative`). Ringkasan ini muncul sebagai kartu terpisah. Jika panggilan gagal, hanya saran berbasis aturan yang ditampilkan.

## Keamanan
Rincian dan daftar periksa go-live: [`docs/SECURITY.md`](docs/SECURITY.md). Default aplikasi adalah mode `production` (aman); untuk lokal atur `APP_ENV=development` di `backend/.env`.

bcrypt + kebijakan sandi · batas percobaan login per IP/akun · sesi PHP dengan batas idle · JWT dengan `token_version` (logout/ganti sandi membatalkan token lama) · ORM SQLAlchemy (query berparameter) ·
validasi Pydantic · isolasi data per usaha pada setiap query · CSRF token pada semua form · escaping output (XSS) ·
cookie sesi `HttpOnly` + `SameSite=Lax` (+`Secure` di HTTPS) · Content-Security-Policy · rahasia di `.env` · kata sandi tidak pernah dikirim ke browser.

## Batasan yang perlu Anda ketahui
- **Paket Pro belum memiliki pembayaran.** Tombol "Pilih Pro" membuka pendaftaran dan memulai dari paket Gratis; fitur tidak dikunci per paket.
- Pembatas percobaan login berjalan di memori satu proses; untuk banyak proses gunakan Redis atau pembatas di gateway.
- Email reset kata sandi memerlukan SMTP (`SMTP_*`). Tanpa SMTP, tautan hanya dicatat di log server dan (mode development) ditampilkan di halaman sebagai tautan uji.
- Chart.js dan font Inter dimuat dari CDN; sediakan salinan lokal jika server Anda tanpa internet.
- Logo dipotong dari gambar desain beresolusi 1×; ganti `frontend/assets/images/logo*.png` dengan berkas logo asli untuk hasil lebih tajam.
- Teks Syarat Penggunaan/Privasi dan artikel panduan adalah contoh; tinjau sebelum peluncuran.

## Struktur
```
untungin-id/
├── frontend/   index.php, login.php, register.php, dashboard.php, transaksi.php, tambah-transaksi.php,
│               inventaris.php, tambah-barang.php, stok.php, hitung-laba.php, laporan.php, saran-ai.php,
│               profile.php, logout.php, forgot-password.php, reset-password.php, password-updated.php, export.php,
│               artikel.php, legal.php · includes/ · assets/ · config/
├── backend/    main.py, requirements.txt, .env.example · app/{models,schemas,routers,services,middleware,utils} · database/ · tests/
├── docs/       API_DOCUMENTATION.md, INSTALLATION.md
└── README.md
```
