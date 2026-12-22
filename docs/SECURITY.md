# Keamanan Untungin.id

## Yang diterapkan
**Autentikasi & sesi**
- Kata sandi di-hash bcrypt (cost 12), tidak pernah disimpan/dikirim sebagai teks. Kebijakan: min. 8 karakter, wajib huruf + angka, menolak sandi umum.
- JWT (HS256) berumur 8 jam dengan klaim wajib `exp/sub/ver`. `token_version` dinaikkan saat logout, ganti sandi, dan reset sandi sehingga semua token lama langsung tidak berlaku.
- Token **hanya** hidup di sesi PHP sisi server; JavaScript browser tidak pernah melihatnya.
- Cookie sesi `HttpOnly`, `SameSite=Lax`, `Secure` + awalan `__Host-` di HTTPS; `session.use_strict_mode`, ID sesi diganti saat login; sesi berakhir setelah 1 jam tidak aktif atau 8 jam sejak login.
- Reset sandi: token acak 256-bit sekali pakai, hanya hash SHA-256 yang disimpan, kedaluwarsa 60 menit, respons "lupa sandi" selalu sama (tidak membocorkan email terdaftar), login dibuat tahan timing-attack.
- Pembatas percobaan: login 8/15 menit per IP+email dan 40/15 menit per IP, registrasi, lupa sandi, reset, dan analisis AI. IP asli pengunjung diteruskan dari PHP ke API (`X-Forwarded-For`, hanya dipercaya dari `TRUSTED_PROXIES`).

**Otorisasi & data**
- Setiap query data disaring `business_id` milik pengguna login; data pengguna lain menghasilkan 404. Diuji di `tests/test_api.py::test_data_isolation`.
- ORM SQLAlchemy (query berparameter) → tanpa SQL injection; pencarian memakai `autoescape`.
- Validasi Pydantic ketat (tipe, rentang, panjang, jumlah digit) + batas ukuran badan 1 MB; constraint `CHECK` di database.

**Web**
- CSRF token pada semua form POST (termasuk login, logout, hapus), dibandingkan dengan `hash_equals`.
- Semua keluaran di-escape (`htmlspecialchars`); data JSON di halaman memakai `JSON_HEX_TAG`; tautan dari data hanya boleh halaman internal (`safe_page`).
- Content-Security-Policy tanpa skrip inline, `frame-ancestors 'none'`, `object-src 'none'`, `X-Frame-Options`, `nosniff`, `Referrer-Policy`, `Permissions-Policy`, HSTS (HTTPS), `Cache-Control: no-store`.
- Ekspor Excel menetralkan *formula injection* (teks berawalan `= + - @` dipaksa jadi teks).
- Error tidak ditampilkan ke pengunjung (`display_errors=0`); file `includes/` dan `config/` menolak akses langsung.
- Kunci/rahasia hanya di `.env`; backend menolak start di production dengan `JWT_SECRET` lemah; `/docs` mati di production.
- **Aman secara bawaan:** `APP_ENV` bawaan adalah `production`. Tautan reset dev dan akun demo hanya aktif bila Anda sengaja mengaturnya untuk lokal.

## Daftar periksa sebelum go-live
1. `APP_ENV=production`, `EXPOSE_DEV_RESET_LINK=false`, `JWT_SECRET` acak ≥ 32 karakter, jangan impor `seed.sql`.
2. HTTPS untuk frontend (Let's Encrypt). Backend hanya mendengarkan `127.0.0.1` atau firewall ke server frontend saja.
3. Pengguna MySQL khusus aplikasi (hanya hak atas `untungin_db`), jangan pakai `root`.
4. Nginx: blokir `/includes/`, `/config/`, dan file `.env`; jangan letakkan `backend/` di dalam document root.
5. Bila PHP di belakang reverse proxy: set `'trust_proxy_header' => true` (frontend) dan `TRUSTED_PROXIES` (backend).
6. Konfigurasikan SMTP agar reset sandi lewat email. Cadangkan database terjadwal. Pantau log.
7. Pertimbangkan self-host Chart.js dan font beserta SRI, lalu hapus CDN dari CSP.
8. Lakukan uji penetrasi/ tinjauan pihak ketiga sebelum menyimpan data pelanggan nyata.

## Batasan yang jujur
- Pembatas percobaan berada di memori satu proses; untuk beberapa worker/server gunakan Redis atau pembatas di gateway/WAF.
- Belum ada 2FA, CAPTCHA, atau kunci akun jangka panjang. Registrasi memberi tahu bila email sudah terdaftar (kompromi kemudahan pakai).
- Chart.js dimuat dari CDN tanpa SRI (hash tidak dapat saya hitung tanpa internet); itu satu-satunya skrip pihak ketiga.
- Kode ini belum diaudit atau diuji penetrasi oleh pihak independen, dan tes otomatis belum saya jalankan di lingkungan ini.
- Ringkasan AI (opsional) mengirim angka usaha dan nama produk ke penyedia model; sebutkan di kebijakan privasi Anda.
