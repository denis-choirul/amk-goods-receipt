import { closeProductDetail, openProductDetail } from './product-detail';
import { initProducts, renderMasterProducts } from './products';
import { initReceiptDetail, openReceiptDetail } from './receipt-detail';
import { initReceiptForm, setFormProducts } from './receipt-form';
import { $, actionButton, cell, dateFormat, notify, numberFormat, productCell, renderPager, request, row, statusCell } from './ui';

let currentPage = 1;
let lastRefresh = 0;
let highlightedId = null;

function receiptRow(receipt) {
    const [first, ...others] = receipt.items;
    const totalQty = receipt.items.reduce((total, item) => total + item.qty, 0);

    const productTd = productCell(first.product.id, `${first.product.sku} - ${first.product.name}`, 'py-3 pr-4 min-w-40');
    if (others.length > 0) {
        productTd.append(` +${others.length} lainnya`);
    }

    const stock =
        others.length > 0
            ? 'Lihat detail'
            : `${numberFormat.format(first.stock_before)} \u2192 ${numberFormat.format(first.stock_after)}`;

    const actionTd = cell('', 'py-3 whitespace-nowrap');
    actionTd.append(actionButton('Detail', 'text-blue-700', () => openReceiptDetail(receipt)));

    const tr = row(
        cell(dateFormat.format(new Date(receipt.created_at)), 'py-3 pr-4 whitespace-nowrap'),
        cell(receipt.reference_no ?? '-', 'py-3 pr-4 max-w-48 break-words'),
        productTd,
        cell(`+${numberFormat.format(totalQty)}`, 'py-3 pr-4 text-right tabular-nums'),
        cell(stock, 'py-3 pr-4 text-right whitespace-nowrap tabular-nums'),
        statusCell(receipt.status, 'py-3 pr-4'),
        actionTd,
    );
    tr.classList.add('cursor-pointer', receipt.id === highlightedId ? 'bg-green-50' : 'hover:bg-slate-50');
    tr.addEventListener('click', (event) => {
        if (!event.target.closest('a, button')) {
            openReceiptDetail(receipt);
        }
    });

    return tr;
}

function renderReceipts(page) {
    const rows = page.data.map(receiptRow);

    if (rows.length === 0) {
        const empty = cell('Belum ada riwayat.', 'py-10 text-center text-slate-600');
        empty.colSpan = 7;
        rows.push(row(empty));
    }

    $('receipts').replaceChildren(...rows);
    renderPager('receipts', page);
    currentPage = page.current_page;
}

async function refresh(page = currentPage) {
    const id = ++lastRefresh;
    const [products, receipts] = await Promise.all([request('/products'), request(`/receipts?page=${page}`)]);

    // Abaikan respons lama jika sudah ada permintaan yang lebih baru.
    if (id === lastRefresh) {
        setFormProducts(products);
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

// Menu berpindah lewat hash, sehingga tombol kembali dan muat ulang tetap di menu yang sama.
function showSection() {
    const productId = location.hash.match(/^#barang-(\d{1,18})$/)?.[1];
    let active = location.hash === '#master-barang' ? 'master-barang' : 'barang-masuk';

    if (productId) {
        active = 'detail-barang';
        openProductDetail(productId);
    } else {
        closeProductDetail();
    }

    document.querySelectorAll('[data-section]').forEach((section) => {
        section.hidden = section.dataset.section !== active;
    });
    document.querySelectorAll('[data-menu]').forEach((link) => {
        // Detail barang adalah bagian dari menu Master Barang.
        if (link.dataset.menu === (productId ? 'master-barang' : active)) {
            link.setAttribute('aria-current', 'page');
        } else {
            link.removeAttribute('aria-current');
        }
    });
}

window.addEventListener('hashchange', () => {
    document.querySelectorAll('dialog[open]').forEach((dialog) => dialog.close());
    $('notification').replaceChildren();
    showSection();
    window.scrollTo(0, 0);
});

async function openPage(page) {
    highlightedId = null;
    try {
        await refresh(page);
    } catch {
        notify('error', 'Gagal memuat data. Coba lagi atau muat ulang halaman.');
    }
}

$('receipts-previous').addEventListener('click', () => openPage(currentPage - 1));
$('receipts-next').addEventListener('click', () => openPage(currentPage + 1));

initReceiptForm({
    refresh,
    onReceiptSaved: async (receipt) => {
        highlightedId = receipt.id;
        await refreshAfterSave(1);
    },
});
initReceiptDetail({ refresh, refreshAfterSave });
initProducts({ refresh, refreshAfterSave });
showSection();
openPage(1);
