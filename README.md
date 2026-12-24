<img src="public/images/logo.png" alt="Logo AMK Goods Receipt" width="200">

# Goods Receipt

Modul mini pencatatan barang masuk dengan standar dasar ERP: stok bertambah secara atomik, input divalidasi ketat, dan setiap perubahan stok meninggalkan jejak audit.

**Stack:** Laravel 13, PostgreSQL, Blade, Tailwind CSS 4, dan JavaScript biasa.

## Kebutuhan

- PHP 8.3 atau lebih baru dengan ekstensi `pdo_pgsql`
- Composer
- Node.js dan npm
- PostgreSQL

## Instalasi

1. Buat dua database PostgreSQL: satu untuk aplikasi, dan `goods_receipt_test` untuk test.
2. Pasang dependensi dan siapkan konfigurasi:

   ```bash
   composer install
   npm install
   cp .env.example .env
   php artisan key:generate
   ```

3. Isi `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD` di `.env`.
4. Buat tabel dan data awal:

   ```bash
   php artisan migrate --seed
   ```

## Menjalankan

```bash
composer run dev
```

Buka http://localhost:8000.

## Test

```bash
php artisan test
```

Test memakai database `goods_receipt_test` dengan user yang sama seperti di `.env`. Jangan arahkan test ke database aplikasi, karena isinya akan dihapus.

## Dokumentasi

- [`docs/rancangan.md`](docs/rancangan.md): fitur, skema, endpoint, alur transaksi, skenario uji, dan alasan keputusan.
- [`AGENTS.md`](AGENTS.md): aturan kerja untuk AI di repo ini.
