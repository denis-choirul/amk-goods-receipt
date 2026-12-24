<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>AMK Goods Receipt</title>
        <link rel="icon" href="{{ asset('favicon.ico') }}">
        <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">

        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="has-[dialog[open]]:overflow-hidden min-h-screen bg-slate-50 font-sans text-slate-900">
        <header class="border-b border-slate-200 bg-white">
            <div class="mx-auto flex max-w-6xl items-center gap-5 px-4 sm:gap-10">
                <a href="#barang-masuk" class="shrink-0">
                    <img src="{{ asset('images/logo.png') }}" alt="AMK Goods Receipt" width="480" height="232" class="h-9 w-auto sm:h-10">
                </a>
                <nav aria-label="Menu utama" class="-mb-px flex gap-3 text-sm whitespace-nowrap sm:gap-6 sm:text-base">
                    <a href="#master-barang" data-menu="master-barang" class="border-b-2 border-transparent px-1 py-5 font-medium text-slate-600 hover:text-slate-900 aria-[current=page]:border-brand aria-[current=page]:text-brand">Master Barang</a>
                    <a href="#barang-masuk" data-menu="barang-masuk" class="border-b-2 border-transparent px-1 py-5 font-medium text-slate-600 hover:text-slate-900 aria-[current=page]:border-brand aria-[current=page]:text-brand">Barang Masuk</a>
                </nav>
            </div>
        </header>

        <main class="mx-auto max-w-6xl px-4 py-6">
            <div id="notification" role="status" aria-live="polite" class="sticky top-2 z-10 mt-4"></div>

            <div data-section="barang-masuk" class="mt-4">
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <h1 class="text-2xl font-semibold">Barang Masuk</h1>
                        <p class="mt-1 text-sm text-slate-600">Klik transaksi untuk melihat detail atau membatalkannya.</p>
                    </div>
                    <button id="open-receipt-form" type="button" class="rounded-md bg-brand px-4 py-2 font-medium text-white hover:bg-brand-dark">+ Catat Barang Masuk</button>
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
                                    <th class="py-2 pr-4 text-right font-medium">Stok</th>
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
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <h1 class="text-2xl font-semibold">Master Barang</h1>
                        <p class="mt-1 text-sm text-slate-600">Klik barang untuk melihat detail dan ledger. Stok hanya berubah lewat Barang Masuk.</p>
                    </div>
                    <button id="open-product-form" type="button" class="rounded-md bg-brand px-4 py-2 font-medium text-white hover:bg-brand-dark">+ Tambah Barang</button>
                </div>

                <section class="mt-6 rounded-lg border border-slate-200 bg-white p-5">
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

            <div data-section="detail-barang" class="mt-4" hidden>
                <a href="#master-barang" class="text-sm font-medium text-brand hover:underline">&larr; Master Barang</a>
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

        <dialog id="receipt-dialog" aria-labelledby="receipt-dialog-title" class="m-auto max-h-[calc(100dvh-2rem)] w-[calc(100%-2rem)] overflow-y-auto rounded-lg bg-white text-slate-900 shadow-xl backdrop:bg-slate-900/50 max-w-3xl">
            <div class="flex items-center justify-between border-b border-slate-200 px-5 py-3">
                <h2 id="receipt-dialog-title" class="text-lg font-semibold">Catat Barang Masuk</h2>
                <form method="dialog"><button aria-label="Tutup" class="-mr-2 rounded-md px-3 py-1 text-2xl leading-none text-slate-600 hover:bg-slate-100">&times;</button></form>
            </div>

            <form id="receipt-form" novalidate>
                <fieldset class="min-w-0">
                    <div class="space-y-5 p-5">
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label for="reference_no" class="block text-sm font-medium">Nomor referensi <span class="font-normal text-slate-500">(opsional)</span></label>
                                <input id="reference_no" name="reference_no" type="text" autocomplete="off" aria-describedby="reference_no-error" class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 aria-invalid:border-red-500">
                                <p id="reference_no-error" class="mt-1 text-sm text-red-700"></p>
                            </div>
                            <div>
                                <label for="note" class="block text-sm font-medium">Catatan <span class="font-normal text-slate-500">(opsional)</span></label>
                                <textarea id="note" name="note" rows="1" aria-describedby="note-error" class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 aria-invalid:border-red-500"></textarea>
                                <p id="note-error" class="mt-1 text-sm text-red-700"></p>
                            </div>
                        </div>

                        <div>
                            <div aria-hidden="true" class="hidden gap-3 border-b border-slate-200 pb-2 text-sm font-medium text-slate-600 sm:grid sm:grid-cols-[minmax(0,1fr)_5rem_8rem_5rem_2rem]">
                                <span>Barang</span>
                                <span class="text-right">Stok kini</span>
                                <span>Jumlah masuk</span>
                                <span class="text-right">Stok nanti</span>
                            </div>
                            <div id="items" class="divide-y divide-slate-100"></div>
                            <button id="add-item" type="button" class="mt-2 text-sm font-medium text-brand hover:underline disabled:cursor-not-allowed disabled:opacity-50">+ Tambah barang</button>
                        </div>
                    </div>

                    <div class="sticky bottom-0 space-y-3 border-t border-slate-200 bg-white px-5 py-4">
                        <div data-notification role="status" aria-live="polite"></div>
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <p id="receipt-summary" class="text-sm text-slate-600"></p>
                            <div class="flex gap-3">
                                <button id="clear-receipt-form" type="button" class="rounded-md border border-slate-300 px-4 py-2 hover:bg-slate-50 disabled:opacity-50">Kosongkan</button>
                                <button id="submit-button" type="submit" class="rounded-md bg-brand px-4 py-2 font-medium text-white hover:bg-brand-dark disabled:cursor-not-allowed disabled:opacity-60">Simpan</button>
                            </div>
                        </div>
                    </div>
                </fieldset>
            </form>
        </dialog>

        <dialog id="receipt-detail-dialog" aria-labelledby="receipt-detail-title" class="m-auto max-h-[calc(100dvh-2rem)] w-[calc(100%-2rem)] overflow-y-auto rounded-lg bg-white text-slate-900 shadow-xl backdrop:bg-slate-900/50 max-w-2xl">
            <div class="flex items-center justify-between border-b border-slate-200 px-5 py-3">
                <h2 id="receipt-detail-title" class="text-lg font-semibold">Detail Transaksi</h2>
                <form method="dialog"><button aria-label="Tutup" class="-mr-2 rounded-md px-3 py-1 text-2xl leading-none text-slate-600 hover:bg-slate-100">&times;</button></form>
            </div>

            <div class="space-y-5 p-5">
                <div>
                    <div class="flex flex-wrap items-center gap-3">
                        <p id="receipt-detail-reference" class="min-w-0 text-xl font-semibold break-words"></p>
                        <span id="receipt-detail-status"></span>
                    </div>
                    <p id="receipt-detail-time" class="mt-1 text-sm text-slate-600"></p>
                    <p id="receipt-detail-voided" class="text-sm text-slate-600"></p>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-slate-200 whitespace-nowrap text-slate-600">
                            <tr>
                                <th class="py-2 pr-4 font-medium">Barang</th>
                                <th class="py-2 pr-4 text-right font-medium">Jumlah masuk</th>
                                <th class="py-2 pr-4 text-right font-medium">Stok sebelum</th>
                                <th class="py-2 pr-4 text-right font-medium">Stok sesudah</th>
                            </tr>
                        </thead>
                        <tbody id="receipt-detail-items" class="divide-y divide-slate-100"></tbody>
                    </table>
                </div>

                <div>
                    <h3 class="text-sm font-medium text-slate-600">Catatan</h3>
                    <p id="receipt-detail-note" class="mt-1 text-sm break-words whitespace-pre-line"></p>
                </div>

                <div data-notification role="status" aria-live="polite"></div>
                <button id="void-receipt" type="button" class="rounded-md border border-red-300 px-4 py-2 font-medium text-red-700 hover:bg-red-50 disabled:cursor-not-allowed disabled:opacity-50">Batalkan (Void)</button>
            </div>
        </dialog>

        <dialog id="product-dialog" aria-labelledby="product-dialog-title" class="m-auto max-h-[calc(100dvh-2rem)] w-[calc(100%-2rem)] max-w-lg overflow-y-auto rounded-lg bg-white text-slate-900 shadow-xl backdrop:bg-slate-900/50">
            <div class="flex items-center justify-between gap-3 border-b border-slate-200 px-5 py-3">
                <h2 id="product-dialog-title" class="min-w-0 text-lg font-semibold break-words">Tambah Barang</h2>
                <form method="dialog"><button aria-label="Tutup" class="-mr-2 rounded-md px-3 py-1 text-2xl leading-none text-slate-600 hover:bg-slate-100">&times;</button></form>
            </div>

            <form id="product-form" novalidate>
                <fieldset class="min-w-0">
                    <div class="space-y-4 p-5">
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
                        <p id="product-stock-note" class="text-sm text-slate-600"></p>
                    </div>

                    <div class="sticky bottom-0 space-y-3 border-t border-slate-200 bg-white px-5 py-4">
                        <div data-notification role="status" aria-live="polite"></div>
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <button id="delete-product" type="button" hidden class="rounded-md border border-red-300 px-4 py-2 font-medium text-red-700 hover:bg-red-50 disabled:cursor-not-allowed disabled:opacity-50">Hapus barang</button>
                            <button type="submit" class="ml-auto rounded-md bg-brand px-4 py-2 font-medium text-white hover:bg-brand-dark disabled:cursor-not-allowed disabled:opacity-60">Simpan</button>
                        </div>
                    </div>
                </fieldset>
            </form>
        </dialog>

        <template id="item-template">
            <div class="grid grid-cols-2 items-start gap-3 py-3 sm:grid-cols-[minmax(0,1fr)_5rem_8rem_5rem_2rem]">
                <div class="col-span-2 sm:col-span-1">
                    <label data-label="product_id" class="block text-sm font-medium sm:sr-only">Barang</label>
                    <select data-field="product_id" class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 aria-invalid:border-red-500 bg-white sm:mt-0"></select>
                    <p data-error="product_id" class="mt-1 text-sm text-red-700"></p>
                </div>
                <div class="sm:py-2 sm:text-right">
                    <span class="block text-sm font-medium sm:sr-only">Stok kini</span>
                    <span data-stock-now class="mt-3 block tabular-nums sm:mt-0"></span>
                </div>
                <div>
                    <label data-label="qty" class="block text-sm font-medium sm:sr-only">Jumlah masuk</label>
                    <input data-field="qty" type="number" min="1" max="1000000" step="1" inputmode="numeric" class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 aria-invalid:border-red-500 sm:mt-0">
                    <p data-error="qty" class="mt-1 text-sm text-red-700"></p>
                </div>
                <div class="sm:py-2 sm:text-right">
                    <span class="block text-sm font-medium sm:sr-only">Stok nanti</span>
                    <span data-stock-next class="block font-medium tabular-nums"></span>
                </div>
                <button data-remove type="button" class="justify-self-end rounded-md px-2 py-1 text-xl leading-none text-red-700 hover:bg-red-50 disabled:opacity-50 sm:mt-1">&times;</button>
            </div>
        </template>
    </body>
</html>
