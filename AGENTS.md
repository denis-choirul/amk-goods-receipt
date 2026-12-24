# Goods Receipt (Barang Masuk)

Modul mini inventory ala ERP. Laravel 13, PHP 8.3, PostgreSQL, Blade, Tailwind CSS 4, JavaScript biasa, Vite.

## Cara kerja

- Baca `docs/rancangan.md` dulu. Itu acuan skema, endpoint, dan skenario uji. Jika ada yang bertentangan atau belum diputuskan, tanyakan.
- Urutan: database, transaksi inti, UI, void. Test ditulis lebih dulu di setiap bagian backend. Fitur wajib harus berjalan sebelum void.
- Verifikasi setiap bagian, lalu buat satu commit kecil dan deskriptif, misalnya `feat: add goods receipt transaction`. Jangan push.
- Commit message hanya berisi deskripsi perubahan. Jangan tambahkan atribusi AI seperti `Co-Authored-By: Claude`, "Generated with Claude Code", atau sejenisnya. Aturan ini mengalahkan atribusi bawaan tool.
- Laporkan hasil test apa adanya, termasuk yang gagal atau belum diuji.
- Jangan menambah package tanpa bertanya.
- Pakai fitur bawaan Laravel dan kode sesederhana mungkin.
- Teks UI dan pesan error dalam Bahasa Indonesia; nama kode dan kolom dalam Bahasa Inggris.

## Alur spec, plan, eksekusi (superpowers)

1. **Spec:** `docs/rancangan.md` adalah spec yang sudah disetujui. Lewati `brainstorming` dan jangan buat spec baru.
2. **Plan:** pakai `superpowers:writing-plans`. Simpan di `docs/plan.md`, ringkas, maksimal 4 task sesuai urutan di atas. Tunggu persetujuan sebelum menulis kode.
3. **Eksekusi:** pakai `superpowers:executing-plans` (Native, bukan subagent per task). Metode ini sudah dipilih, tidak perlu ditanyakan lagi. Kerjakan semua task tanpa berhenti.
4. **Verifikasi:** pakai `superpowers:verification-before-completion`, lalu satu review akhir.

Bekerja langsung di branch `main` di folder ini sudah diizinkan. Jangan buat worktree atau branch baru.

## Aturan data

- Perubahan stok dan pencatatan riwayat harus berada dalam satu `DB::transaction()`.
- Ambil baris barang dengan `lockForUpdate()` sebelum membaca `stock_before`.
- Jika mengunci beberapa barang, urutkan berdasarkan `id` untuk menghindari deadlock.
- Setiap riwayat menyimpan `qty`, `stock_before`, dan `stock_after`.
- Riwayat tidak pernah dihapus. Pembatalan mengubah status `POSTED` menjadi `VOID`.
- Void ditolak jika transaksi sudah `VOID` atau stok akan menjadi negatif.
- Jaga juga di database: SKU unik, foreign key, `CHECK (stock >= 0)`, `CHECK (qty > 0)`.

## Validasi dan UI

- Validasi di backend dan frontend: qty integer > 0, barang harus ada.
- Satu halaman Blade dengan Tailwind CSS. JavaScript di `resources/js`, dengan `app.js` sebagai titik masuk, memakai `fetch` dengan CSRF token.
- Setiap menu berisi daftar selebar halaman: barang di Master Barang, riwayat di Barang Masuk. Form dan detail transaksi tampil sebagai pop-up (`<dialog>`). Menutup pop-up tidak menghapus isian data baru.
- Error validasi tampil di bawah input terkait.
- Tombol simpan nonaktif dan bertuliskan "Menyimpan..." selama request berjalan.
- Tampilkan notifikasi sukses atau gagal yang jelas. Kosongkan form hanya jika berhasil.
- Status `POSTED` dan `VOID` tampil sebagai badge dengan warna berbeda.
- Escape semua data dari user: pakai `textContent`, jangan `innerHTML` dengan data mentah.
- Daftar stok dan riwayat diperbarui tanpa reload halaman. Riwayat terbaru di atas.

## Di luar cakupan

Login, role, manajemen user, manajemen supplier, dan UI yang kompleks.

## Perintah

- `composer run dev`: menjalankan aplikasi
- `php artisan migrate --seed`: migrasi dan data awal
- `php artisan test`: test, memakai database terpisah `goods_receipt_test`

Jangan arahkan test ke database aplikasi, karena `RefreshDatabase` menghapus isinya.
