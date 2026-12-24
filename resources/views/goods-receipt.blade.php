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
            <nav aria-label="Menu utama" class="mb-6 flex gap-6 border-b border-slate-200">
                <a href="#barang-masuk" data-menu="barang-masuk" class="border-b-2 border-transparent px-1 py-2 font-medium text-slate-600 hover:text-slate-900 aria-[current=page]:border-blue-700 aria-[current=page]:text-blue-700">Barang Masuk</a>
                <a href="#master-barang" data-menu="master-barang" class="border-b-2 border-transparent px-1 py-2 font-medium text-slate-600 hover:text-slate-900 aria-[current=page]:border-blue-700 aria-[current=page]:text-blue-700">Master Barang</a>
            </nav>

            <div id="notification" role="status" aria-live="polite" class="sticky top-2 z-10 mt-4"></div>

            <div data-section="barang-masuk" class="mt-4">
                <h1 class="text-2xl font-semibold">Barang Masuk</h1>
                <p class="mt-1 text-sm text-slate-600">Catat penerimaan barang. Stok dan riwayat langsung diperbarui.</p>

                <div class="mt-4 grid items-start gap-6 lg:grid-cols-2">
                    <section class="min-w-0 rounded-lg border border-slate-200 bg-white p-5">
                        <h2 class="text-lg font-semibold">Form Barang Masuk</h2>

                        <form id="receipt-form" class="mt-4" novalidate>
                            <fieldset class="min-w-0 space-y-4">
                                <div id="items" class="space-y-3"></div>
                                <button id="add-item" type="button" class="text-sm font-medium text-blue-700 hover:underline disabled:cursor-not-allowed disabled:opacity-50">+ Tambah barang</button>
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
                        <h2 class="text-lg font-semibold">Daftar Barang</h2>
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
                    <h2 class="text-lg font-semibold">Riwayat Barang Masuk</h2>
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
                        <button id="receipts-previous" type="button" disabled class="rounded-md border border-slate-300 px-3 py-1.5 hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-50">Sebelumnya</button>
                        <span id="receipts-page"></span>
                        <button id="receipts-next" type="button" disabled class="rounded-md border border-slate-300 px-3 py-1.5 hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-50">Berikutnya</button>
                    </nav>
                </section>
            </div>

            <div data-section="master-barang" class="mt-4" hidden>
                <h1 class="text-2xl font-semibold">Master Barang</h1>
                <p class="mt-1 text-sm text-slate-600">Kelola data barang. Stok hanya berubah lewat Barang Masuk.</p>

                <div class="mt-4 grid items-start gap-6 lg:grid-cols-3">
                    <section class="min-w-0 rounded-lg border border-slate-200 bg-white p-5">
                        <h2 id="product-form-title" class="text-lg font-semibold">Tambah Barang</h2>

                        <form id="product-form" class="mt-4" novalidate>
                            <fieldset class="min-w-0 space-y-4">
                                <div>
                                    <label for="sku" class="block text-sm font-medium">SKU</label>
                                    <input id="sku" name="sku" type="text" autocomplete="off" aria-describedby="sku-error" class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 aria-invalid:border-red-500">
                                    <p id="sku-error" class="mt-1 text-sm text-red-700"></p>
                                </div>
                                <div>
                                    <label for="name" class="block text-sm font-medium">Nama barang</label>
                                    <input id="name" name="name" type="text" autocomplete="off" aria-describedby="name-error" class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 aria-invalid:border-red-500">
                                    <p id="name-error" class="mt-1 text-sm text-red-700"></p>
                                </div>
                                <div class="flex gap-3">
                                    <button type="submit" class="rounded-md bg-blue-700 px-4 py-2 font-medium text-white hover:bg-blue-800 disabled:cursor-not-allowed disabled:opacity-60">Simpan</button>
                                    <button id="cancel-edit" type="button" hidden class="rounded-md border border-slate-300 px-4 py-2 hover:bg-slate-50 disabled:opacity-50">Batal</button>
                                </div>
                            </fieldset>
                        </form>
                    </section>

                    <section class="min-w-0 rounded-lg border border-slate-200 bg-white p-5 lg:col-span-2">
                        <h2 class="text-lg font-semibold">Daftar Barang</h2>
                        <p id="product-summary" class="mt-1 text-sm text-slate-600"></p>
                        <div class="mt-4 overflow-x-auto">
                            <table class="w-full text-left text-sm">
                                <thead class="border-b border-slate-200 whitespace-nowrap text-slate-600">
                                    <tr>
                                        <th class="py-2 pr-4 font-medium">SKU</th>
                                        <th class="py-2 pr-4 font-medium">Nama</th>
                                        <th class="py-2 pr-4 text-right font-medium">Stok</th>
                                        <th class="py-2 pr-4 font-medium">Info stok</th>
                                        <th class="py-2 font-medium">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody id="master-products" class="divide-y divide-slate-100"></tbody>
                            </table>
                        </div>
                    </section>
                </div>
            </div>

            <div data-section="detail-barang" class="mt-4" hidden>
                <a href="#master-barang" class="text-sm font-medium text-blue-700 hover:underline">&larr; Master Barang</a>
                <div class="mt-2 flex flex-wrap items-center gap-3">
                    <h1 id="detail-title" class="min-w-0 text-2xl font-semibold break-words"></h1>
                    <span id="detail-stock-info"></span>
                </div>

                <div id="detail-content" hidden>
                    <dl class="mt-4 grid grid-cols-2 gap-3 lg:grid-cols-4">
                        <div class="rounded-lg border border-slate-200 bg-white p-4">
                            <dt class="text-sm text-slate-600">Stok awal</dt>
                            <dd id="detail-opening" class="mt-1 text-xl font-semibold tabular-nums"></dd>
                        </div>
                        <div class="rounded-lg border border-slate-200 bg-white p-4">
                            <dt class="text-sm text-slate-600">Barang masuk</dt>
                            <dd id="detail-posted" class="mt-1 text-xl font-semibold tabular-nums"></dd>
                        </div>
                        <div class="rounded-lg border border-slate-200 bg-white p-4">
                            <dt class="text-sm text-slate-600">Stok saat ini</dt>
                            <dd id="detail-stock" class="mt-1 text-xl font-semibold tabular-nums"></dd>
                        </div>
                        <div class="rounded-lg border border-slate-200 bg-white p-4">
                            <dt class="text-sm text-slate-600">Dibatalkan (void)</dt>
                            <dd id="detail-void" class="mt-1 text-xl font-semibold tabular-nums"></dd>
                        </div>
                    </dl>
                    <p class="mt-2 text-sm text-slate-600">Stok awal + barang masuk = stok saat ini. Jumlah yang dibatalkan tidak ikut dihitung.</p>

                    <section class="mt-6 rounded-lg border border-slate-200 bg-white p-5">
                        <h2 class="text-lg font-semibold">Ledger Stok</h2>
                        <div class="mt-4 overflow-x-auto">
                            <table class="w-full text-left text-sm">
                                <thead class="border-b border-slate-200 whitespace-nowrap text-slate-600">
                                    <tr>
                                        <th class="py-2 pr-4 font-medium">Waktu</th>
                                        <th class="py-2 pr-4 font-medium">Nomor referensi</th>
                                        <th class="py-2 pr-4 text-right font-medium">Jumlah masuk</th>
                                        <th class="py-2 pr-4 text-right font-medium">Stok sebelum</th>
                                        <th class="py-2 pr-4 text-right font-medium">Stok sesudah</th>
                                        <th class="py-2 pr-4 font-medium">Catatan</th>
                                        <th class="py-2 pr-4 font-medium">Status</th>
                                    </tr>
                                </thead>
                                <tbody id="ledger" class="divide-y divide-slate-100"></tbody>
                            </table>
                        </div>
                        <nav aria-label="Halaman ledger" class="mt-4 flex items-center justify-between gap-3 text-sm">
                            <button id="ledger-previous" type="button" disabled class="rounded-md border border-slate-300 px-3 py-1.5 hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-50">Sebelumnya</button>
                            <span id="ledger-page"></span>
                            <button id="ledger-next" type="button" disabled class="rounded-md border border-slate-300 px-3 py-1.5 hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-50">Berikutnya</button>
                        </nav>
                    </section>
                </div>
            </div>
        </main>

        <template id="item-template">
            <div class="grid gap-3 rounded-md border border-slate-200 p-3 sm:grid-cols-[minmax(0,1fr)_9rem]">
                <div>
                    <label data-label="product_id" class="block text-sm font-medium">Barang</label>
                    <select data-field="product_id" class="mt-1 w-full rounded-md border border-slate-300 bg-white px-3 py-2 aria-invalid:border-red-500"></select>
                    <p data-error="product_id" class="mt-1 text-sm text-red-700"></p>
                </div>
                <div>
                    <label data-label="qty" class="block text-sm font-medium">Jumlah masuk</label>
                    <input data-field="qty" type="number" min="1" max="1000000" step="1" inputmode="numeric" class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 aria-invalid:border-red-500">
                    <p data-error="qty" class="mt-1 text-sm text-red-700"></p>
                </div>
                <button data-remove type="button" class="justify-self-start text-sm font-medium text-red-700 hover:underline disabled:opacity-50 sm:col-span-2">Hapus barang</button>
            </div>
        </template>
    </body>
</html>
