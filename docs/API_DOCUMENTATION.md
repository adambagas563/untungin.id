# Dokumentasi REST API Untungin.id

Basis URL: `http://127.0.0.1:8000/api` · Dokumentasi interaktif otomatis: `/docs` (mode development).

## Format respons
```json
{ "success": true, "data": { }, "message": "opsional", "meta": { } }
{ "success": false, "error": { "code": "validation_error", "message": "…", "details": [ { "field": "amount", "message": "…" } ] } }
```
Kode status: `200/201` sukses · `401` belum/tidak valid login · `404` tidak ditemukan (juga untuk data milik pengguna lain) · `409` konflik (email/SKU ganda, stok terpakai) · `422` validasi · `429` terlalu banyak percobaan · `500` kesalahan server.

Autentikasi: header `Authorization: Bearer <access_token>` pada semua endpoint kecuali yang bertanda 🔓.
Semua data otomatis dibatasi ke usaha milik pengguna yang login.

## Autentikasi
| Metode | Path | Keterangan |
|---|---|---|
| POST 🔓 | `/auth/register` | `{full_name, business_name, email, password(min 8), accept_terms:true}` → token + user + business |
| POST 🔓 | `/auth/login` | `{email, password}` → token. Dibatasi 8 percobaan/15 menit per IP+email |
| POST | `/auth/logout` | Membatalkan semua token pengguna |
| GET | `/auth/me` | Pengguna + usaha |
| POST 🔓 | `/auth/forgot-password` | `{email}`. Respons selalu sama. `data.dev_reset_url` hanya di development tanpa SMTP |
| GET 🔓 | `/auth/reset-password/check?token=` | `{valid:boolean}` |
| POST 🔓 | `/auth/reset-password` | `{token, password}` |

## Profil
`GET /profile` · `PUT /profile {full_name, business_name, business_type?, phone?}` · `POST /profile/password {current_password, new_password}` (mengembalikan token baru)

## Dashboard
`GET /dashboard?month=YYYY-MM` → `period, summary{income,expense,profit,margin,count,change,compare_label}, trend{labels,income,expense}, recent_transactions, low_stock, top_products, suggestion, business`

## Transaksi
| Metode | Path | Keterangan |
|---|---|---|
| GET | `/transactions` | Query: `q, type(income\|expense), start, end, category_id, payment_method, page, page_size(≤100)`. `meta.totals` berisi total sesuai filter |
| GET | `/transactions/{id}` | Detail + items |
| POST | `/transactions` | Lihat badan di bawah |
| PUT | `/transactions/{id}` | Badan sama; stok disesuaikan ulang |
| DELETE | `/transactions/{id}` | Stok dikembalikan |

```json
{ "type": "income", "transaction_date": "2026-12-20", "category_id": 1, "description": "Penjualan kopi susu",
  "amount": 450000, "payment_method": "qris", "notes": null,
  "items": [ { "product_id": 6, "quantity": 30, "unit_price": 12000 } ] }
```
`amount` boleh dikosongkan bila `items` ada (dihitung otomatis). Item pada pemasukan **mengurangi** stok (ditolak 422 bila tidak cukup); pada pengeluaran **menambah** stok.
`payment_method`: `tunai | transfer | qris | e_wallet | lainnya`.

## Kategori
`GET /categories?type=` · `POST /categories {name, type}`

## Produk & inventaris
| Metode | Path | Keterangan |
|---|---|---|
| GET | `/products` | Query `q, status(aman\|menipis\|habis), page, page_size`. `meta.counts` = jumlah per status |
| POST | `/products` | `{sku, name, unit, stock, min_stock, cost_price, sell_price, product_category?, notes?}` |
| GET | `/products/{id}` | Termasuk 30 gerakan stok terakhir |
| PUT | `/products/{id}` | Tanpa `stock` |
| DELETE | `/products/{id}` | |
| POST | `/products/{id}/movements` | `{movement_type: in\|out\|adjustment, quantity, notes?}`; untuk `adjustment`, `quantity` = stok sebenarnya |
| GET | `/products/units` | Daftar satuan |
| GET | `/inventory/movements?limit=` | Riwayat stok terbaru seluruh barang |

## Hitung laba / HPP
| Metode | Path | Keterangan |
|---|---|---|
| POST | `/profit-calculator` | `{product_name, raw_material_cost, production_cost, packaging_cost, operational_cost, quantity, unit, selling_price, target_margin_percent(0–<95), save?, product_id?, apply_to_product?}` |
| GET | `/profit-calculator/history` | Riwayat tersimpan |
| GET / DELETE | `/profit-calculator/{id}` | |

Rumus: `HPP = total biaya ÷ jumlah` · `laba = harga jual − HPP` · `margin = laba ÷ harga jual × 100` · `rekomendasi = HPP ÷ (1 − target margin)` dibulatkan ke atas per Rp100.

## Laporan
| Path | Keterangan |
|---|---|
| `GET /reports?period=harian\|mingguan\|bulanan\|tahunan\|kustom&ref=YYYY-MM-DD&start=&end=` | Ringkasan, seri grafik, kategori, produk, transaksi (maks. 100) |
| `GET /reports/summary` | Ringkasan + perubahan vs periode sebelumnya |
| `GET /reports/export?format=pdf\|xlsx&period=&ref=` | Berkas unduhan |

Periode: harian = 7 hari terakhir · mingguan = 4 pekan terakhir · bulanan = bulan dari `ref` (bulan berjalan dibandingkan dengan rentang hari yang sama bulan lalu) · tahunan = tahun dari `ref`.

## Saran AI
`POST /ai/analyze` (dibatasi 12/10 menit) → `{recommendations[], narrative|null, method: "rules"|"llm+rules", ai_configured, generated_at}`
`GET /ai/recommendations` → hasil analisis terakhir.
