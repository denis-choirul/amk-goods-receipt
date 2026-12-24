import {
    $,
    actionButton,
    badge,
    cell,
    clickableRow,
    handleSubmit,
    notify,
    notifyFailure,
    numberFormat,
    openDialog,
    productCell,
    request,
    row,
    showErrors,
} from './ui';

const dialog = $('product-dialog');
const form = $('product-form');
const fields = ['sku', 'name'];

let editing = null;
let highlightedId = null;
let refresh;
let refreshAfterSave;

// `product` kosong berarti menambah barang baru.
function fillForm(product) {
    editing = product;
    $('product-dialog-title').textContent = product ? `Ubah Barang ${product.sku}` : 'Tambah Barang';
    $('product-stock-note').textContent = product
        ? `Stok saat ini ${numberFormat.format(product.stock)}. Stok hanya berubah lewat Barang Masuk.`
        : 'Stok awal 0. Tambahkan stok lewat Barang Masuk.';
    $('delete-product').hidden = !product;
    $('sku').value = product?.sku ?? '';
    $('name').value = product?.name ?? '';
    showErrors(fields, {});
}

function openForm(product = null) {
    // Isian barang baru yang belum disimpan dipertahankan saat pop-up dibuka lagi.
    // Selama penyimpanan berjalan, isian yang sedang dikirim tidak diganti.
    const saving = form.querySelector('fieldset').disabled;
    if ((product || editing) && !saving) {
        fillForm(product);
    }
    openDialog(dialog);
    $('sku').focus();
}

export function renderMasterProducts(products) {
    const rows = products.map((product) => {
        const stockInfo = cell('', 'py-3 pr-4');
        stockInfo.append(
            product.stock > 0
                ? badge('Tersedia', 'bg-green-100 text-green-800')
                : badge('Habis', 'bg-red-100 text-red-800'),
        );

        const actions = cell('', 'py-3 whitespace-nowrap');
        actions.append(actionButton('Ubah', 'text-blue-700', () => openForm(product)));

        const tr = row(
            productCell(product.id, product.sku, 'py-3 pr-4 min-w-28 max-w-48 break-words'),
            cell(product.name, 'py-3 pr-4 min-w-40 max-w-md break-words'),
            cell(numberFormat.format(product.stock), 'py-3 pr-4 text-right tabular-nums'),
            stockInfo,
            actions,
        );

        return clickableRow(tr, product.id === highlightedId, () => {
            location.hash = `#barang-${product.id}`;
        });
    });

    if (rows.length === 0) {
        const empty = cell('Belum ada barang.', 'py-10 text-center text-slate-600');
        empty.colSpan = 5;
        rows.push(row(empty));
    }

    const emptyStock = products.filter((product) => product.stock === 0).length;
    $('product-summary').textContent = `${numberFormat.format(products.length)} barang, ${numberFormat.format(emptyStock)} stok habis`;
    $('master-products').replaceChildren(...rows);
}

// Daftar di layar mungkin sudah basi: perbarui, lalu tampilkan alasan penolakan jika ada.
function handleRejection(error) {
    refresh().catch(() => {});

    if (error.status !== 404 && error.status !== 409) {
        return false;
    }

    notify('error', error.body?.message ?? 'Permintaan ditolak.');

    return true;
}

async function deleteProduct() {
    const product = editing;
    if (!confirm(`Hapus barang ${product.sku} - ${product.name} (stok ${numberFormat.format(product.stock)})? Tindakan ini tidak bisa diurungkan.`)) {
        return;
    }

    const button = $('delete-product');
    button.disabled = true;

    try {
        await request(`/products/${product.id}`, { method: 'DELETE' });
        dialog.close();
        fillForm(null);
        notify('success', 'Barang berhasil dihapus.');
        await refreshAfterSave();
    } catch (error) {
        if (!handleRejection(error)) {
            notifyFailure(error);
        }
    } finally {
        button.disabled = false;
    }
}

function validate(input) {
    const errors = {};

    if (!input.sku) {
        errors.sku = ['SKU wajib diisi.'];
    } else if (input.sku.length > 255) {
        errors.sku = ['SKU maksimal 255 karakter.'];
    }
    if (!input.name) {
        errors.name = ['Nama barang wajib diisi.'];
    } else if (input.name.length > 255) {
        errors.name = ['Nama barang maksimal 255 karakter.'];
    }

    return errors;
}

export function initProducts(callbacks) {
    ({ refresh, refreshAfterSave } = callbacks);

    handleSubmit(form, () => fields, {
        validate,
        save: (input) =>
            request(editing ? `/products/${editing.id}` : '/products', {
                method: editing ? 'PUT' : 'POST',
                body: JSON.stringify(input),
            }),
        onSaved: async (product) => {
            const message = editing ? 'Barang berhasil diubah.' : 'Barang berhasil ditambahkan.';
            dialog.close();
            fillForm(null);
            highlightedId = product.id;
            notify('success', message);
            await refreshAfterSave();
        },
        onError: handleRejection,
    });

    $('open-product-form').addEventListener('click', () => openForm());
    $('delete-product').addEventListener('click', deleteProduct);
    // Firefox mempertahankan status nonaktif saat halaman dimuat ulang.
    $('delete-product').disabled = false;
    fillForm(null);
}
