import { $, actionButton, badge, cell, handleSubmit, notify, notifyFailure, numberFormat, productCell, request, row, showErrors } from './ui';

const form = $('product-form');
const fields = ['sku', 'name'];

let editingId = null;
let refresh;
let refreshAfterSave;

function openForm(product = null) {
    editingId = product?.id ?? null;
    $('product-form-title').textContent = product ? `Ubah Barang ${product.sku}` : 'Tambah Barang';
    $('cancel-edit').hidden = !product;
    $('sku').value = product?.sku ?? '';
    $('name').value = product?.name ?? '';
    showErrors(fields, {});
}

export function renderMasterProducts(products) {
    const rows = products.map((product) => {
        const stockInfo = cell('');
        stockInfo.append(
            product.stock > 0
                ? badge('Tersedia', 'bg-green-100 text-green-800')
                : badge('Habis', 'bg-red-100 text-red-800'),
        );

        const actions = cell('', 'space-x-4 py-2 whitespace-nowrap');
        actions.append(
            actionButton('Ubah', 'text-blue-700', () => {
                openForm(product);
                $('sku').focus();
            }),
            actionButton('Hapus', 'text-red-700', (button) => deleteProduct(product, button)),
        );

        return row(
            productCell(product.id, product.sku, 'py-2 pr-4 min-w-28 max-w-48 break-words'),
            cell(product.name, 'py-2 pr-4 min-w-40 max-w-64 break-words'),
            cell(numberFormat.format(product.stock), 'py-2 pr-4 text-right tabular-nums'),
            stockInfo,
            actions,
        );
    });

    if (rows.length === 0) {
        const empty = cell('Belum ada barang.', 'py-6 text-center text-slate-600');
        empty.colSpan = 5;
        rows.push(row(empty));
    }

    const emptyStock = products.filter((product) => product.stock === 0).length;
    $('product-summary').textContent = `${numberFormat.format(products.length)} barang, ${numberFormat.format(emptyStock)} stok habis`;
    $('master-products').replaceChildren(...rows);
}

// 404 dan 409 berarti daftar di layar sudah basi atau aksinya ditolak: tampilkan alasannya lalu muat ulang.
async function handleRejection(error) {
    if (error.status !== 404 && error.status !== 409) {
        return false;
    }

    notify('error', error.body?.message ?? 'Permintaan ditolak.');
    await refresh().catch(() => {});

    return true;
}

async function deleteProduct(product, button) {
    if (!confirm(`Hapus barang ${product.sku} - ${product.name} (stok ${numberFormat.format(product.stock)})? Tindakan ini tidak bisa diurungkan.`)) {
        return;
    }

    button.disabled = true;

    try {
        await request(`/products/${product.id}`, { method: 'DELETE' });
        if (editingId === product.id) {
            openForm();
        }
        notify('success', 'Barang berhasil dihapus.');
        await refreshAfterSave();
    } catch (error) {
        if (!(await handleRejection(error))) {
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
            request(editingId ? `/products/${editingId}` : '/products', {
                method: editingId ? 'PUT' : 'POST',
                body: JSON.stringify(input),
            }),
        onSaved: async () => {
            notify('success', editingId ? 'Barang berhasil diubah.' : 'Barang berhasil ditambahkan.');
            openForm();
            await refreshAfterSave();
        },
        onError: handleRejection,
    });

    $('cancel-edit').addEventListener('click', () => openForm());
}
