import { closeProductDetail, openProductDetail } from './product-detail';
import { initProducts, renderMasterProducts } from './products';
import {
    $,
    actionButton,
    cell,
    dateFormat,
    handleSubmit,
    notify,
    notifyFailure,
    numberFormat,
    productCell,
    renderPager,
    request,
    row,
    statusCell,
} from './ui';

const form = $('receipt-form');
const itemFields = ['product_id', 'qty'];
const maxItems = 50;

let products = [];
let currentPage = 1;
let lastRefresh = 0;

function actionCell(receipt) {
    const td = cell('', 'py-2 whitespace-nowrap');

    if (receipt.status === 'POSTED') {
        td.append(actionButton('Batalkan (Void)', 'text-red-700', (button) => voidReceipt(receipt, button)));
    }

    return td;
}

function fillProductOptions(select) {
    const selected = select.value;
    select.replaceChildren(
        new Option('Pilih barang', ''),
        ...products.map((product) => new Option(`${product.sku} - ${product.name}`, product.id)),
    );
    select.value = products.some((product) => String(product.id) === selected) ? selected : '';
}

// Id input mengikuti kunci error Laravel, misalnya "items.0.qty".
function numberItemRows() {
    const itemRows = [...$('items').children];

    itemRows.forEach((itemRow, index) => {
        itemFields.forEach((field) => {
            const id = `items.${index}.${field}`;
            const input = itemRow.querySelector(`[data-field="${field}"]`);
            input.id = id;
            input.setAttribute('aria-describedby', `${id}-error`);
            itemRow.querySelector(`[data-label="${field}"]`).htmlFor = id;
            itemRow.querySelector(`[data-error="${field}"]`).id = `${id}-error`;
        });

        const removeButton = itemRow.querySelector('[data-remove]');
        removeButton.hidden = itemRows.length === 1;
        removeButton.setAttribute('aria-label', `Hapus barang ke-${index + 1}`);
    });

    $('add-item').hidden = itemRows.length >= maxItems;
}

function addItemRow() {
    const itemRow = $('item-template').content.firstElementChild.cloneNode(true);
    fillProductOptions(itemRow.querySelector('[data-field="product_id"]'));
    itemRow.querySelector('[data-remove]').addEventListener('click', () => {
        itemRow.remove();
        numberItemRows();
        $('add-item').focus();
    });
    $('items').append(itemRow);
    numberItemRows();

    return itemRow;
}

function resetForm() {
    form.reset();
    $('items').replaceChildren();
    addItemRow();
}

function receiptFields() {
    const items = [...$('items').children].flatMap((_, index) =>
        itemFields.map((field) => `items.${index}.${field}`),
    );

    return [...items, 'reference_no', 'note'];
}

function readItems(input) {
    return [...$('items').children].map((_, index) => ({
        product_id: input[`items.${index}.product_id`],
        qty: Number(input[`items.${index}.qty`]),
    }));
}

function renderProducts() {
    $('products').replaceChildren(
        ...products.map((product) =>
            row(
                productCell(product.id, product.sku, 'py-2 pr-4 whitespace-nowrap'),
                cell(product.name),
                cell(numberFormat.format(product.stock), 'py-2 text-right tabular-nums'),
            ),
        ),
    );

    form.querySelectorAll('[data-field="product_id"]').forEach(fillProductOptions);
}

function renderReceipts(page) {
    const numeric = 'py-2 pr-4 text-right tabular-nums';
    const rows = page.data.flatMap((receipt) =>
        receipt.items.map((item, index) => {
            const itemCells = [
                productCell(item.product.id, `${item.product.sku} - ${item.product.name}`, 'py-2 pr-4 min-w-40'),
                cell(`+${numberFormat.format(item.qty)}`, numeric),
                cell(numberFormat.format(item.stock_before), numeric),
                cell(numberFormat.format(item.stock_after), numeric),
            ];
            if (index > 0) {
                return row(...itemCells);
            }

            // Data dokumen cukup tampil sekali, membentang di semua baris barangnya.
            const span = (td) => {
                td.rowSpan = receipt.items.length;

                return td;
            };

            return row(
                span(cell(dateFormat.format(new Date(receipt.created_at)), 'py-2 pr-4 whitespace-nowrap')),
                span(cell(receipt.reference_no ?? '-', 'py-2 pr-4 max-w-48 break-words')),
                ...itemCells,
                span(cell(receipt.note ?? '-', 'py-2 pr-4 max-w-64 break-words whitespace-pre-line')),
                span(statusCell(receipt.status)),
                span(actionCell(receipt)),
            );
        }),
    );

    if (rows.length === 0) {
        const empty = cell('Belum ada riwayat.', 'py-6 text-center text-slate-600');
        empty.colSpan = 9;
        rows.push(row(empty));
    }

    $('receipts').replaceChildren(...rows);
    renderPager('receipts', page);
    currentPage = page.current_page;
}

async function refresh(page = currentPage) {
    const id = ++lastRefresh;
    const [latestProducts, receipts] = await Promise.all([request('/products'), request(`/receipts?page=${page}`)]);

    // Abaikan respons lama jika sudah ada permintaan yang lebih baru.
    if (id === lastRefresh) {
        products = latestProducts;
        renderProducts();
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
    const chosen = new Set();

    readItems(input).forEach(({ product_id: productId, qty }, index) => {
        if (!productId) {
            errors[`items.${index}.product_id`] = ['Pilih barang yang tersedia.'];
        } else if (chosen.has(productId)) {
            errors[`items.${index}.product_id`] = ['Barang yang sama tidak boleh dipilih dua kali.'];
        }
        chosen.add(productId);

        if (!Number.isInteger(qty) || qty < 1 || qty > 1000000) {
            errors[`items.${index}.qty`] = ['Jumlah harus berupa bilangan bulat 1 sampai 1.000.000.'];
        }
    });
    if (input.reference_no.length > 255) {
        errors.reference_no = ['Nomor referensi maksimal 255 karakter.'];
    }
    if (input.note.length > 1000) {
        errors.note = ['Catatan maksimal 1000 karakter.'];
    }

    return errors;
}

handleSubmit(form, receiptFields, {
    validate,
    save: (input) =>
        request('/receipts', {
            method: 'POST',
            body: JSON.stringify({ items: readItems(input), reference_no: input.reference_no, note: input.note }),
        }),
    onSaved: async () => {
        resetForm();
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

$('receipts-previous').addEventListener('click', () => openPage(currentPage - 1));
$('receipts-next').addEventListener('click', () => openPage(currentPage + 1));

$('add-item').addEventListener('click', () => addItemRow().querySelector('select').focus());

resetForm();
initProducts({ refresh, refreshAfterSave });
showSection();
openPage(1);
