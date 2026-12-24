# Goods Receipt Implementation Plan

> **Untuk agen pelaksana:** WAJIB memakai `superpowers:executing-plans` (Native) dan `superpowers:test-driven-development`. Centang `- [ ]` saat langkah selesai.

**Goal:** Satu halaman untuk mencatat barang masuk, melihat stok dan riwayat, serta membatalkan transaksi, dengan stok yang selalu konsisten.

**Architecture:** Controller tipis mengembalikan JSON, `GoodsReceiptService` menjadi satu-satunya tempat stok berubah, dan constraint PostgreSQL menjadi pertahanan terakhir. Halaman Blade hanya kerangka; `app.js` mengambil dan merender semua data lewat satu jalur `fetch`.

**Tech Stack:** Laravel 13, PHP 8.3, PostgreSQL, Blade, Tailwind CSS 4, JavaScript biasa, Vite, PHPUnit 12.

**Spec:** `docs/rancangan.md`, dengan aturan kerja, data, dan UI di `AGENTS.md`. Baca keduanya sebelum mulai.

## Global Constraints

- Tanpa package baru. Pakai fitur bawaan Laravel dan kode sesederhana mungkin.
- Teks UI dan pesan error berbahasa Indonesia; nama kode dan kolom berbahasa Inggris.
- Stok dan riwayat berubah dalam satu `DB::transaction()`; `lockForUpdate()` sebelum membaca stok; beberapa barang dikunci urut `id`.
- Riwayat tidak pernah dihapus.
- `qty` integer 1 sampai 1000000.
- Test hanya memakai database `goods_receipt_test`.
- Satu commit per task, tanpa atribusi AI, tanpa push.

## Review Focus

Kondisi yang tidak disebut di skenario uji spec, tetapi paling mungkin mengenai pengguna:

1. Respons POST hilang di jaringan padahal data tersimpan: UI meminta pengguna memeriksa riwayat dulu, isi form tetap ada. (Task 3)
2. Simpan berhasil tetapi muat ulang daftar gagal: tetap dilaporkan sebagai simpan berhasil, dengan peringatan terpisah. (Task 3)
3. Dua request bersamaan dengan referensi sama lolos validasi: 422 di `reference_no`, bukan 500. (Task 2)
4. Referensi kosong atau hanya spasi pada beberapa transaksi: disimpan `null` dan tidak dianggap duplikat. (Task 2)
5. Nama barang, referensi, atau catatan berisi HTML: tampil sebagai teks. (Task 3)

---

### Task 1: Database

**Files:**
- Create: `database/migrations/2026_12_24_000001_create_products_table.php`, `..._000002_create_goods_receipts_table.php`, `..._000003_create_receipt_items_table.php`
- Create: `app/Models/Product.php`, `app/Models/GoodsReceipt.php`, `app/Models/ReceiptItem.php`
- Create: `database/seeders/ProductSeeder.php`
- Modify: `database/seeders/DatabaseSeeder.php`
- Test: `tests/Feature/DatabaseTest.php`

**Interfaces (produces):**
- `Product`: `sku`, `name`, `stock`
- `GoodsReceipt`: konstanta `POSTED = 'POSTED'` dan `VOID = 'VOID'`; `items(): HasMany` dengan foreign key `receipt_id`; cast `voided_at` ke datetime
- `ReceiptItem`: `product(): BelongsTo`, `receipt(): BelongsTo` ke `GoodsReceipt` lewat `receipt_id`

- [ ] **Step 1: Siapkan lingkungan.** `composer install`, `npm install`, dan `.env` berisi kredensial PostgreSQL. Run: `php artisan test`. Expected: test bawaan PASS.
- [ ] **Step 2: Tulis `DatabaseTest`** (`RefreshDatabase`):

| Test | Assertion |
| --- | --- |
| `test_seeder_creates_five_products` | 5 barang; `SKU-001` bernama "Produk A", stok 10 |
| `test_seeder_can_rerun_without_resetting_stock` | Seed, ubah stok SKU-001 ke 15, seed lagi: tetap 5 barang, stok 15 |
| `test_database_rejects_invalid_rows` (data provider) | `QueryException` untuk: SKU ganda, stok -1, `reference_no` ganda, status `DRAFT`, qty 0, `stock_after` ≠ `stock_before + qty`, `product_id` tidak ada |
| `test_reference_no_can_be_null_repeatedly` | Dua dokumen dengan `reference_no` null tersimpan |
| `test_used_product_cannot_be_deleted` | Hapus barang yang punya item: `QueryException` |

- [ ] **Step 3: Pastikan gagal.** Run: `php artisan test --filter=DatabaseTest`. Expected: FAIL karena tabel dan model belum ada.
- [ ] **Step 4: Tulis migrasi** sesuai tabel Skema di spec. `CHECK` dibuat dengan `DB::statement`; foreign key memakai `restrictOnDelete()` dan diberi index. `stock` default 0, `status` default `POSTED`.
- [ ] **Step 5: Tulis model dan seeder.** `ProductSeeder` memakai `Product::firstOrCreate(['sku' => ...], ['name' => ..., 'stock' => ...])`: SKU-001 Produk A 10, SKU-002 Produk B 25, SKU-003 Produk C 0, SKU-004 Produk D 50, SKU-005 Produk E 100. `DatabaseSeeder` hanya memanggil `ProductSeeder`; pembuatan Test User dihapus karena gagal saat seed kedua.
- [ ] **Step 6: Verifikasi.** Run: `php artisan test`, lalu `php artisan migrate --seed` dan `php artisan db:seed`. Expected: semua PASS, seed kedua tanpa error.
- [ ] **Step 7: Commit** `feat: add goods receipt schema and product seeder`

### Task 2: Transaksi inti

**Files:**
- Create: `app/Services/GoodsReceiptService.php`, `app/Http/Requests/StoreGoodsReceiptRequest.php`
- Create: `app/Http/Controllers/ProductController.php`, `app/Http/Controllers/GoodsReceiptController.php`
- Modify: `routes/web.php`
- Test: `tests/Feature/ReceiveGoodsTest.php`

**Interfaces:**
- Consumes: model dan seeder Task 1
- Produces: `GoodsReceiptService::receive(int $productId, int $qty, ?string $referenceNo, ?string $note): GoodsReceipt`, dengan `items.product` sudah dimuat
- `GET /products`: array `{id, sku, name, stock}`, urut `sku`
- `GET /receipts?page=N`: hasil `paginate(10)` bawaan Laravel (`data`, `current_page`, `last_page`, `total`), dengan `data` berisi `{id, reference_no, note, status, voided_at, created_at, items: [{id, qty, stock_before, stock_after, product: {id, sku, name}}]}`, urut `id` menurun
- `POST /receipts`: 201 berisi satu objek receipt berbentuk sama; 422 memakai format error bawaan Laravel

- [ ] **Step 1: Tulis `ReceiveGoodsTest`** (`RefreshDatabase`, seed di `setUp`, request dengan `postJson`/`getJson`):

| Test | Assertion |
| --- | --- |
| `test_receives_goods` | +5 ke SKU-001, `GRN-001`: 201, stok 15, item 10 ke 15, `POSTED` |
| `test_rejects_invalid_qty` (0, -3, 1.5, "abc", 1000001, kosong) | 422 di `qty`; stok 10; 0 dokumen; 0 item |
| `test_rejects_missing_product` (kosong, 999999) | 422 di `product_id`; 0 dokumen |
| `test_rejects_used_reference` | `GRN-001` kedua: 422 di `reference_no`, stok tetap 15 |
| `test_rejects_reference_taken_during_request` | Listener `GoodsReceipt::creating` menyisipkan referensi sama lewat `DB::table`: 422 di `reference_no`, stok 10 |
| `test_blank_references_are_not_duplicates` | Dua POST dengan referensi `"  "`: keduanya 201, tersimpan `null` |
| `test_rolls_back_when_item_fails` | `ReceiptItem::creating` melempar exception: 500, stok 10, 0 dokumen |
| `test_rolls_back_when_stock_update_fails` | `Product::updating` melempar exception: 500, stok 10, 0 dokumen, 0 item |
| `test_locks_product_before_reading_stock` | `DB::listen`: query `products` pertama di dalam `receive()` memuat `for update` |
| `test_lists_products_and_latest_receipts_first` | Bentuk JSON sesuai Interfaces; receipt terakhir di `data.0` |
| `test_paginates_receipts` | 11 receipt: halaman 1 berisi 10, halaman 2 berisi receipt pertama, `last_page` 2 |

- [ ] **Step 2: Pastikan gagal.** Run: `php artisan test --filter=ReceiveGoodsTest`. Expected: FAIL, 404 atau class belum ada.
- [ ] **Step 3: Tulis `StoreGoodsReceiptRequest`.** `product_id`: `bail, required, integer, exists`; `qty`: `bail, required, integer, between:1,1000000`; `reference_no`: `nullable, string, max:255, unique`; `note`: `nullable, string, max:1000`. Pesan Indonesia lewat `messages()`:
  - qty: "Jumlah harus berupa bilangan bulat 1 sampai 1.000.000."
  - barang: "Pilih barang yang tersedia."
  - referensi terpakai: "Nomor referensi sudah digunakan."
  - terlalu panjang: "Nomor referensi maksimal 255 karakter." dan "Catatan maksimal 1000 karakter."
- [ ] **Step 4: Tulis `receive()`** sesuai empat langkah di spec. Stok diperbarui lewat model (`$product->update()`) supaya event berjalan.
- [ ] **Step 5: Tulis controller dan route.** `GoodsReceiptController::store` mengubah `UniqueConstraintViolationException` menjadi `ValidationException` di `reference_no` dengan pesan yang sama.
- [ ] **Step 6: Verifikasi test.** Run: `php artisan test`. Expected: semua PASS.
- [ ] **Step 7: Buktikan lock dengan proses sungguhan.** `RefreshDatabase` tidak bisa menguji dua koneksi. Dengan `DB_DATABASE=goods_receipt_test`, jalankan `migrate:fresh --seed`, lalu 20 proses `php artisan tinker --execute` paralel yang masing-masing memanggil `receive()` +5 untuk SKU-001. Expected: stok 110, 20 item, tidak ada `stock_before` yang sama.
- [ ] **Step 8: Commit** `feat: add goods receipt transaction`

### Task 3: UI

**Files:**
- Create: `resources/views/goods-receipt.blade.php`
- Modify: `resources/js/app.js`, `routes/web.php`, `tests/TestCase.php` (`withoutVite()` di `setUp`)
- Delete: `resources/views/welcome.blade.php`, `tests/Feature/ExampleTest.php`
- Test: `tests/Feature/PageTest.php`

**Interfaces:**
- Consumes: endpoint Task 2
- Produces di `app.js`: `request(url, options)` (header `Accept`, `Content-Type`, `X-CSRF-TOKEN`; melempar error dengan `status` dan `body`), `notify(type, message)`, `refresh()` (muat ulang stok, pilihan barang, dan riwayat), `renderReceipts(page)`

- [ ] **Step 1: Tulis `PageTest::test_shows_goods_receipt_page`:** `GET /` 200, memuat `meta name="csrf-token"`, "Barang Masuk", "Stok Barang", dan "Riwayat". Run: `php artisan test --filter=PageTest`. Expected: FAIL.
- [ ] **Step 2: Tulis halaman Blade** (`lang="id"`): form (Barang, Jumlah masuk, Nomor referensi, Catatan) di kiri, stok di kanan, riwayat selebar halaman di bawah; bertumpuk di ponsel dan tabel bisa digeser. Tiap input punya elemen error di bawahnya, dihubungkan dengan `aria-describedby`. Area notifikasi memakai `aria-live`.
- [ ] **Step 3: Tulis `app.js`.** Perilaku yang mengikat:
  - Semua data dirender dengan `textContent`. Status tampil sebagai badge: hijau `POSTED`, abu-abu `VOID`. Waktu diformat `id-ID` di zona waktu browser. Daftar kosong menampilkan "Belum ada riwayat."
  - Riwayat punya tombol "Sebelumnya" dan "Berikutnya" serta teks "Halaman X dari Y", tanpa reload. Setelah simpan kembali ke halaman 1; setelah void tetap di halaman yang sama.
  - Validasi sebelum kirim memakai aturan dan pesan yang sama dengan Task 2.
  - Tombol nonaktif dan bertuliskan "Menyimpan..." selama request, lalu selalu dipulihkan.
  - 201: "Barang masuk berhasil dicatat.", form dikosongkan, lalu `refresh()`. Jika `refresh()` gagal: "Data tersimpan, tetapi daftar gagal diperbarui. Muat ulang halaman."
  - 422: error di bawah input terkait, form tetap terisi.
  - 419: "Sesi berakhir. Muat ulang halaman lalu coba lagi."
  - Jaringan putus atau 5xx: "Gagal menghubungi server. Periksa riwayat sebelum mencoba lagi.", form tetap terisi.
- [ ] **Step 4: Verifikasi otomatis.** Run: `php artisan test` dan `npm run build`. Expected: semua PASS, build berhasil.
- [ ] **Step 5: Verifikasi di browser** dengan `composer run dev`, karena tidak ada framework test JavaScript:
  - Simpan +5 berhasil tanpa reload; qty 0, -3, 1.5 ditolak di bawah input.
  - Klik ganda cepat menghasilkan satu request.
  - Referensi terpakai menampilkan error dari server.
  - Catatan `<img src=x onerror=alert(1)>` tampil sebagai teks.
  - `fetch` yang dibuat gagal saat POST, lalu hanya saat `refresh()`, menampilkan pesan masing-masing.
  - Pagination berpindah halaman, dan tombolnya nonaktif di ujung.
  - Tata letak benar pada lebar 375px dan 1280px.
- [ ] **Step 6: Commit** `feat: add goods receipt page`

### Task 4: Void

**Files:**
- Modify: `app/Services/GoodsReceiptService.php`, `app/Http/Controllers/GoodsReceiptController.php`, `routes/web.php`, `resources/js/app.js`
- Test: `tests/Feature/VoidReceiptTest.php`

**Interfaces:**
- Consumes: `receive()` dari Task 2; `request()`, `notify()`, `refresh()`, `renderReceipts()` dari Task 3
- Produces: `GoodsReceiptService::void(int $receiptId): GoodsReceipt`; `POST /receipts/{id}/void` mengembalikan 200 berisi objek receipt, 409 berisi `{message}`, atau 404

- [ ] **Step 1: Tulis `VoidReceiptTest`** (`RefreshDatabase`, seed, +5 ke SKU-001 dengan `GRN-001`):

| Test | Assertion |
| --- | --- |
| `test_voids_receipt` | 200, stok 10, `VOID`, `voided_at` terisi, item tetap 10 ke 15 |
| `test_rejects_second_void` | 409 "Transaksi sudah dibatalkan.", stok tetap 10 |
| `test_rejects_void_that_makes_stock_negative` | Stok diubah langsung ke 3: 409 "Stok tidak cukup untuk membatalkan transaksi.", stok 3, tetap `POSTED` |
| `test_voided_reference_stays_used` | POST `GRN-001` lagi: 422 di `reference_no` |
| `test_unknown_receipt_returns_404` | `/receipts/999999/void`: 404 |
| `test_rolls_back_when_status_update_fails` | `GoodsReceipt::updating` melempar exception: 500, stok 15, `POSTED` |
| `test_locks_receipt_then_products` | `DB::listen`: query `for update` ke `goods_receipts` mendahului `products`, yang memuat `order by "id"` |

- [ ] **Step 2: Pastikan gagal.** Run: `php artisan test --filter=VoidReceiptTest`. Expected: FAIL, route belum ada.
- [ ] **Step 3: Tulis `void()`, controller, dan route** sesuai tiga langkah di spec. Penolakan memakai `ConflictHttpException` bawaan Symfony; route dibatasi `->where('id', '[0-9]{1,18}')`.
- [ ] **Step 4: Tambahkan tombol "Batalkan (Void)"** hanya pada baris `POSTED`. Konfirmasi memakai `confirm()`; tombol nonaktif selama request. Berhasil: "Transaksi berhasil dibatalkan." lalu `refresh()`. 409: tampilkan pesan server lalu `refresh()`. Error lain mengikuti Task 3.
- [ ] **Step 5: Verifikasi.** Run: `php artisan test` dan `npm run build`. Expected: semua PASS. Di browser: void mengembalikan stok, badge berubah, tombol hilang; void dari tab kedua yang belum diperbarui menampilkan pesan 409.
- [ ] **Step 6: Commit** `feat: add goods receipt void`

---

**Penutup:** jalankan `superpowers:verification-before-completion`, lalu satu review akhir untuk seluruh perubahan. Laporkan hasil apa adanya, termasuk yang tidak diuji. GRN-07 (multi-item) dan menu Master Barang ditambahkan setelah plan ini selesai, atas permintaan; lihat `docs/rancangan.md`.
