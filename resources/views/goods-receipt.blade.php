<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>Barang Masuk</title>

        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-slate-50 font-sans text-slate-900">
        <main class="mx-auto max-w-6xl px-4 py-8">
            <h1 class="text-2xl font-semibold">Barang Masuk</h1>
            <p class="mt-1 text-sm text-slate-600">Catat penerimaan barang. Stok dan riwayat langsung diperbarui.</p>

            <div id="notification" role="status" aria-live="polite" class="sticky top-2 z-10 mt-4"></div>

            <div class="mt-4 grid items-start gap-6 lg:grid-cols-2">
                <section class="min-w-0 rounded-lg border border-slate-200 bg-white p-5">
                    <h2 class="text-lg font-semibold">Form Barang Masuk</h2>

                    <form id="receipt-form" class="mt-4" novalidate>
                        <fieldset id="receipt-fields" class="min-w-0 space-y-4">
                            <div>
                                <label for="product_id" class="block text-sm font-medium">Barang</label>
                                <select id="product_id" name="product_id" aria-describedby="product_id-error" class="mt-1 w-full rounded-md border border-slate-300 bg-white px-3 py-2 aria-invalid:border-red-500">
                                    <option value="">Pilih barang</option>
                                </select>
                                <p id="product_id-error" class="mt-1 text-sm text-red-700"></p>
                            </div>
                            <div>
                                <label for="qty" class="block text-sm font-medium">Jumlah masuk</label>
                                <input id="qty" name="qty" type="number" min="1" max="1000000" step="1" inputmode="numeric" aria-describedby="qty-error" class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 aria-invalid:border-red-500">
                                <p id="qty-error" class="mt-1 text-sm text-red-700"></p>
                            </div>
                            <div>
                                <label for="reference_no" class="block text-sm font-medium">Nomor referensi <span class="font-normal text-slate-500">(opsional)</span></label>
                                <input id="reference_no" name="reference_no" type="text" autocomplete="off" aria-describedby="reference_no-error" class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 aria-invalid:border-red-500">
                                <p id="reference_no-error" class="mt-1 text-sm text-red-700"></p>
                            </div>
                            <div>
                                <label for="note" class="block text-sm font-medium">Catatan <span class="font-normal text-slate-500">(opsional)</span></label>
                                <textarea id="note" name="note" rows="3" aria-describedby="note-error" class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 aria-invalid:border-red-500"></textarea>
                                <p id="note-error" class="mt-1 text-sm text-red-700"></p>
                            </div>
                            <button id="submit-button" type="submit" class="w-full rounded-md bg-blue-700 px-4 py-2 font-medium text-white hover:bg-blue-800 disabled:cursor-not-allowed disabled:opacity-60 sm:w-auto">Simpan</button>
                        </fieldset>
                    </form>
                </section>

                <section class="min-w-0 rounded-lg border border-slate-200 bg-white p-5">
                    <h2 class="text-lg font-semibold">Stok Barang</h2>
                    <div class="mt-4 overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="border-b border-slate-200 text-slate-600">
                                <tr>
                                    <th class="py-2 pr-4 font-medium">SKU</th>
                                    <th class="py-2 pr-4 font-medium">Nama</th>
                                    <th class="py-2 text-right font-medium">Stok</th>
                                </tr>
                            </thead>
                            <tbody id="products" class="divide-y divide-slate-100"></tbody>
                        </table>
                    </div>
                </section>
            </div>

            <section class="mt-6 rounded-lg border border-slate-200 bg-white p-5">
                <h2 class="text-lg font-semibold">Riwayat</h2>
                <div class="mt-4 overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-slate-200 whitespace-nowrap text-slate-600">
                            <tr>
                                <th class="py-2 pr-4 font-medium">Waktu</th>
                                <th class="py-2 pr-4 font-medium">Nomor referensi</th>
                                <th class="py-2 pr-4 font-medium">Barang</th>
                                <th class="py-2 pr-4 text-right font-medium">Jumlah masuk</th>
                                <th class="py-2 pr-4 text-right font-medium">Stok sebelum</th>
                                <th class="py-2 pr-4 text-right font-medium">Stok sesudah</th>
                                <th class="py-2 pr-4 font-medium">Catatan</th>
                                <th class="py-2 pr-4 font-medium">Status</th>
                                <th class="py-2 font-medium">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="receipts" class="divide-y divide-slate-100"></tbody>
                    </table>
                </div>
                <nav aria-label="Halaman riwayat" class="mt-4 flex items-center justify-between gap-3 text-sm">
                    <button id="previous-page" type="button" disabled class="rounded-md border border-slate-300 px-3 py-1.5 hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-50">Sebelumnya</button>
                    <span id="page-info"></span>
                    <button id="next-page" type="button" disabled class="rounded-md border border-slate-300 px-3 py-1.5 hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-50">Berikutnya</button>
                </nav>
            </section>
        </main>
    </body>
</html>
