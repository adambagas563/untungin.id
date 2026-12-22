# Database Untungin.id (MySQL 8)

| File | Fungsi |
|------|--------|
| `schema.sql` | Membuat database `untungin_db` dan 11 tabel (users, businesses, transactions, transaction_items, categories, products, inventory_movements, product_costs, saved_calculations, ai_recommendations, password_resets). **Menghapus tabel lama dengan nama yang sama.** |
| `seed.sql` | Data demonstrasi: akun `demo@untungin.id`, usaha "Kedai Rasa Nusantara", barang, dan ±150 transaksi 60 hari terakhir (tanggal relatif terhadap hari impor). |

```bash
mysql -u root -p < schema.sql
mysql -u root -p untungin_db < seed.sql
mysql -u root -p -e "CREATE USER 'untungin'@'localhost' IDENTIFIED BY 'GANTI_PASSWORD'; GRANT ALL ON untungin_db.* TO 'untungin'@'localhost';"
```

Kata sandi akun demo tidak ada di file SQL. Saat server Python pertama kali berjalan (selain mode production),
ia mengisi hash bcrypt dari `DEMO_PASSWORD` di `.env` (bawaan `Demo12345!`).
Untuk production, jangan impor `seed.sql`.

## Relasi utama
`users 1—n businesses` · `businesses 1—n categories/products/transactions/saved_calculations/ai_recommendations` ·
`transactions 1—n transaction_items` · `products 1—n inventory_movements/product_costs`.
Setiap tabel data memiliki `business_id`; seluruh query backend difilter dengan usaha milik pengguna yang login.
