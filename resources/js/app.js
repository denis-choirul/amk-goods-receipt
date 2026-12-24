import { initProducts, renderMasterProducts } from './products';
import { $, actionButton, badge, cell, handleSubmit, notify, notifyFailure, numberFormat, request, row } from './ui';

const form = $('receipt-form');
const fields = ['product_id', 'qty', 'reference_no', 'note'];

const dateFormat = new Intl.DateTimeFormat('id-ID', { dateStyle: 'medium', timeStyle: 'short' });

let currentPage = 1;
let lastRefresh = 0;

function statusCell(status) {
    const td = cell('');
    td.append(badge(status, status === 'POSTED' ? 'bg-green-100 text-green-800' : 'bg-slate-200 text-slate-700'));

    return td;
}

function actionCell(receipt) {
    const td = cell('', 'py-2 whitespace-nowrap');

    if (receipt.status === 'POSTED') {
        td.append(actionButton('Batalkan (Void)', 'text-red-700', (button) => voidReceipt(receipt, button)));
    }

    return td;
}

function renderProducts(products) {
    $('products').replaceChildren(
        ...products.map((product) =>
            row(
                cell(product.sku, 'py-2 pr-4 whitespace-nowrap'),
                cell(product.name),
                cell(numberFormat.format(product.stock), 'py-2 text-right tabular-nums'),
            ),
        ),
    );

    const select = $('product_id');
    const selected = select.value;
    select.replaceChildren(
        new Option('Pilih barang', ''),
        ...products.map((product) => new Option(`${product.sku} - ${product.name}`, product.id)),
    );
    select.value = products.some((product) => String(product.id) === selected) ? selected : '';
}

function renderReceipts(page) {
    const numeric = 'py-2 pr-4 text-right tabular-nums';
    const rows = page.data.flatMap((receipt) =>
        receipt.items.map((item) =>
            row(
                cell(dateFormat.format(new Date(receipt.created_at)), 'py-2 pr-4 whitespace-nowrap'),
                cell(receipt.reference_no ?? '-', 'py-2 pr-4 max-w-48 break-words'),
                cell(`${item.product.sku} - ${item.product.name}`, 'py-2 pr-4 min-w-40'),
                cell(`+${numberFormat.format(item.qty)}`, numeric),
                cell(numberFormat.format(item.stock_before), numeric),
                cell(numberFormat.format(item.stock_after), numeric),
                cell(receipt.note ?? '-', 'py-2 pr-4 max-w-64 break-words whitespace-pre-line'),
                statusCell(receipt.status),
                actionCell(receipt),
            ),
        ),
    );

    if (rows.length === 0) {
        const empty = cell('Belum ada riwayat.', 'py-6 text-center text-slate-600');
        empty.colSpan = 9;
        rows.push(row(empty));
    }

    $('receipts').replaceChildren(...rows);
    $('page-info').textContent = `Halaman ${page.current_page} dari ${page.last_page}`;
    $('previous-page').disabled = page.current_page <= 1;
    $('next-page').disabled = page.current_page >= page.last_page;
    currentPage = page.current_page;
}

async function refresh(page = currentPage) {
    const id = ++lastRefresh;
    const [products, receipts] = await Promise.all([request('/products'), request(`/receipts?page=${page}`)]);

    // Abaikan respons lama jika sudah ada permintaan yang lebih baru.
    if (id === lastRefresh) {
        renderProducts(products);
        renderMasterProducts(products);
        renderReceipts(receipts);
    }
}

async function refreshAfterSave(page) {
    try {
        await refresh(page);
    } catch {
        notify('warning', 'Data tersimpan, tetapi daftar gagal diperbarui. Muat ulang halaman.');
    }
}

function validate(input) {
    const errors = {};
    const qty = Number(input.qty);

    if (!input.product_id) {
        errors.product_id = ['Pilih barang yang tersedia.'];
    }
    if (!Number.isInteger(qty) || qty < 1 || qty > 1000000) {
        errors.qty = ['Jumlah harus berupa bilangan bulat 1 sampai 1.000.000.'];
    }
    if (input.reference_no.length > 255) {
        errors.reference_no = ['Nomor referensi maksimal 255 karakter.'];
    }
    if (input.note.length > 1000) {
        errors.note = ['Catatan maksimal 1000 karakter.'];
    }

    return errors;
}

handleSubmit(form, fields, {
    validate,
    save: (input) =>
        request('/receipts', { method: 'POST', body: JSON.stringify({ ...input, qty: Number(input.qty) }) }),
    onSaved: async () => {
        form.reset();
        notify('success', 'Barang masuk berhasil dicatat.');
        await refreshAfterSave(1);
    },
});

async function voidReceipt(receipt, button) {
    const label = receipt.reference_no ? `transaksi ${receipt.reference_no}` : 'transaksi ini';
    if (!confirm(`Batalkan ${label}? Stok akan dikurangi dan pembatalan tidak bisa diurungkan.`)) {
        return;
    }

    button.disabled = true;

    try {
        await request(`/receipts/${receipt.id}/void`, { method: 'POST' });
        notify('success', 'Transaksi berhasil dibatalkan.');
        await refreshAfterSave(currentPage);
    } catch (error) {
        if (error.status === 409) {
            notify('error', error.body.message);
            await refresh().catch(() => {});
        } else {
            notifyFailure(error);
        }
    } finally {
        button.disabled = false;
    }
}

// Menu berpindah lewat hash, sehingga tombol kembali dan muat ulang tetap di menu yang sama.
function showSection() {
    const active = location.hash === '#master-barang' ? 'master-barang' : 'barang-masuk';

    document.querySelectorAll('[data-section]').forEach((section) => {
        section.hidden = section.dataset.section !== active;
    });
    document.querySelectorAll('[data-menu]').forEach((link) => {
        if (link.dataset.menu === active) {
            link.setAttribute('aria-current', 'page');
        } else {
            link.removeAttribute('aria-current');
        }
    });
}

window.addEventListener('hashchange', () => {
    $('notification').replaceChildren();
    showSection();
    window.scrollTo(0, 0);
});

async function openPage(page) {
    try {
        await refresh(page);
    } catch {
        notify('error', 'Gagal memuat data. Coba lagi atau muat ulang halaman.');
    }
}

$('previous-page').addEventListener('click', () => openPage(currentPage - 1));
$('next-page').addEventListener('click', () => openPage(currentPage + 1));

initProducts({ refresh, refreshAfterSave });
showSection();
openPage(1);
