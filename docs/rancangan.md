# Rancangan Goods Receipt

Spesifikasi modul barang masuk. Aturan kerja, aturan data, dan aturan UI ada di `AGENTS.md`.

## Fitur

| Kode | Fitur | Prioritas |
| --- | --- | --- |
| BRG-01 | Daftar barang: SKU, nama, stok | Wajib |
| BRG-02 | Seeder barang awal | Wajib |
| BRG-03 | Menu Master Barang: tambah, ubah, hapus, info stok | Tambahan |
| BRG-04 | Halaman detail barang: ringkasan stok dan ledger per barang | Tambahan |
| GRN-01 | Form barang masuk | Wajib |
| GRN-02 | Validasi frontend dan backend | Wajib |
| GRN-03 | Simpan atomik | Wajib |
| GRN-04 | Cegah double submit | Wajib |
| GRN-05 | Notifikasi sukses atau gagal | Wajib |
| RWT-01 | Riwayat, terbaru di atas | Wajib |
| RWT-02 | Stok dan riwayat diperbarui tanpa reload | Wajib |
| RWT-03 | Pagination riwayat, 10 transaksi per halaman | Tambahan |
| RWT-04 | Detail transaksi di pop-up: semua barang, stok sebelum dan sesudah, catatan, tombol void | Tambahan |
| GRN-06 | Nomor referensi unik | Stretch |
| VOD-01 | Void transaksi | Stretch |
| VOD-02 | Tolak void yang tidak sah | Stretch |
| GRN-07 | Multi-item di form | Stretch |

## Istilah

| Label di UI | Nama di kode |
| --- | --- |
| Barang | `products` |
| Barang masuk | `goods_receipts` |
| Item barang masuk | `receipt_items` |
| Nomor referensi | `reference_no` |
| Catatan | `note` |
| Jumlah masuk | `qty` |
| Stok sebelum, stok sesudah | `stock_before`, `stock_after` |
| Batalkan (Void) | `void` |

## Skema

Semua tabel punya `id` bigint, `created_at`, dan `updated_at`. Foreign key memakai `RESTRICT`.

| Tabel | Kolom | Aturan |
| --- | --- | --- |
| `products` | `sku` varchar | Unik |
| | `name` varchar | |
| | `stock` bigint | `CHECK (stock >= 0)` |
| `goods_receipts` | `reference_no` varchar, nullable | Unik jika diisi, tetap terpakai setelah void |
| | `note` text, nullable | Boleh berulang |
| | `status` varchar | `POSTED` (default) atau `VOID`, dijaga `CHECK` |
| | `voided_at` timestamp, nullable | Diisi saat void |
| `receipt_items` | `receipt_id`, `product_id` | Foreign key |
| | `qty` integer | `CHECK (qty > 0)` |
| | `stock_before`, `stock_after` bigint | `CHECK (stock_after = stock_before + qty)` |

Seeder: 5 barang, termasuk `SKU-001` "Produk A" dengan stok 10. Aman dijalankan ulang tanpa mereset stok.

## Endpoint

Semua di `routes/web.php`, sehingga CSRF tetap aktif.

| Method | Path | Fungsi | Respons |
| --- | --- | --- | --- |
| GET | `/` | Halaman utama | 200 |
| GET | `/products` | Daftar barang dan stok | 200 |
| POST | `/products` | Tambah barang, stok awal selalu 0 | 201, 422 jika input salah |
| GET | `/products/{id}` | Detail barang dan ringkasan stok | 200, 404 |
| GET | `/products/{id}/ledger` | Ledger barang, terbaru di atas, 10 per halaman | 200, 404 |
| PUT | `/products/{id}` | Ubah SKU dan nama | 200, 404, 422 |
| DELETE | `/products/{id}` | Hapus barang | 204, 404, 409 jika punya riwayat |
| GET | `/receipts` | Riwayat, terbaru di atas | 200 |
| POST | `/receipts` | Catat barang masuk | 201, 422 jika input salah |
| POST | `/receipts/{id}/void` | Batalkan transaksi | 200, 409 jika tidak boleh |

Riwayat dibagi 10 transaksi per halaman lewat `?page=N`.

Input `POST /receipts`: `items` (1 sampai 50 baris berisi `product_id` yang harus ada dan tidak berulang, serta `qty` integer 1 sampai 1000000), `reference_no` (opsional, unik), `note` (opsional).

## Transaksi

| Lapis | Tugas |
| --- | --- |
| Form Request | Validasi bentuk dan nilai input |
| Controller | Menerima request, mengembalikan JSON |
| `GoodsReceiptService` | Transaction, locking, aturan stok. Satu-satunya tempat stok berubah |
| Model | Relasi antar tabel |

**`receive()`**, dalam satu transaction:

1. Kunci semua barang, urut `id`.
2. Simpan dokumen `POSTED`.
3. Untuk setiap barang: baca `stock_before`, hitung `stock_after`, simpan item riwayat, perbarui stok.

**`void()`**, dalam satu transaction:

1. Kunci dokumen. Tolak jika sudah `VOID`.
2. Kunci barang, urut `id`. Tolak jika stok akan negatif.
3. Kurangi stok, ubah status menjadi `VOID`, isi `voided_at`.

## Skenario uji

| Skenario | Aksi | Hasil |
| --- | --- | --- |
| Berhasil | +5 ke SKU-001 dengan GRN-001 | Stok 15, riwayat 10 ke 15, `POSTED` |
| Gagal validasi | Qty 0, -3, atau 1.5 | 422, stok tetap 15, riwayat tidak bertambah |
| Rollback | Pencatatan riwayat dibuat gagal | Stok tidak berubah |
| Referensi sama | GRN-001 dikirim lagi | 422, stok tetap 15 |
| Multi-item | Dua barang dalam satu dokumen, salah satunya tidak valid | 422, tidak ada stok yang berubah |
| Void | Batalkan transaksi pertama | Stok 10, `VOID`, riwayat tetap ada |
| Void kedua | Batalkan transaksi yang sama | 409, stok tetap 10 |

## Alasan keputusan

- **Stok awal di detail barang dihitung, bukan disimpan:** stok saat ini dikurangi semua penerimaan `POSTED`. Ini benar selama stok hanya berubah lewat `GoodsReceiptService`.
- **Stok tidak bisa diisi di Master Barang:** stok hanya berubah lewat `GoodsReceiptService`, sehingga setiap perubahan punya riwayat.
- **Barang dengan riwayat tidak bisa dihapus:** jejak transaksi harus tetap utuh, termasuk yang sudah `VOID`.
- **Transaction:** stok dan riwayat harus berhasil atau batal bersama.
- **Lock sebelum baca:** tanpa lock, dua penerimaan +5 pada stok 10 bisa sama-sama menyimpan 15. Dengan lock, hasilnya 20.
- **Dokumen dan item dipisah:** multi-item ditambahkan tanpa mengubah skema.
- **Constraint di database:** pertahanan terakhir jika ada bug di aplikasi.
- **Void mengubah status:** sesuai soal, dan jejak transaksi tetap ada.
- **Blade dan JavaScript biasa:** cukup untuk satu halaman.

## Hal terbuka

Pakai usulan ini kecuali diputuskan lain.

| Hal | Usulan |
| --- | --- |
| Referensi dari transaksi `VOID` dipakai lagi | Tidak boleh |
| Nomor referensi wajib diisi | Tetap opsional, sesuai soal |
| Pengiriman ulang tanpa nomor referensi | Dicegah lewat tombol nonaktif saja. Batasan yang diketahui |
| Pencatatan void | Ubah status, bukan entri reversal |

## Backlog

- Entri reversal terpisah di ledger.
- Idempotency key per form.
- Login dan role, supaya jejak audit mencatat pelakunya.
- Manajemen supplier.
