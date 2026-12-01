# Fresh & Clean Laundry Express

Sistem Informasi Operasional & Transaksi Laundry berbasis **PHP 8.4 (PDO PostgreSQL)** dan **PostgreSQL** (skema 12 tabel ternormalisasi 3NF).

## Prasyarat

- PHP >= 8.2 dengan ekstensi `pdo_pgsql` aktif
- PostgreSQL >= 14 (database `fresh_clean_laundry`)

## Struktur Proyek

- `public/index.php` — Front controller & router utama
- `public/assets/style.css` — Sistem desain (Light & Dark mode) sesuai `DESIGN.md`
- `app/` — Koneksi PostgreSQL PDO (`db.php`), autentikasi sesi (`auth.php`), helper (`helpers.php`), dan layout (`layout.php`)
- `pages/` — Seluruh halaman operasional (Beranda, Cek Status, Login, Dashboard, Pelanggan, Pegawai, Layanan, Transaksi, Proses Cuci, Pengiriman, Bahan Baku, Laporan)
- `db/` — Skema 12 tabel (`schema.sql`), data awal (`seed.sql`), dan skrip setup (`setup.php`)

## Cara Menjalankan

1. Salin `.env.example` menjadi `.env` dan sesuaikan `DATABASE_URL` dengan kredensial PostgreSQL Anda:
   ```env
   DATABASE_URL="postgresql://postgres:PASSWORD_ANDA@localhost:5432/fresh_clean_laundry"
   ```

2. Pastikan database `fresh_clean_laundry` sudah dibuat di PostgreSQL, lalu jalankan skema dan data awal:
   ```bash
   php db/setup.php
   ```

3. Jalankan server pengembangan PHP:
   ```bash
   php -S localhost:8000 -t public
   ```
   Buka `http://localhost:8000`.
