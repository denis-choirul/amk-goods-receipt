import { $, handleSubmit, notify, numberFormat, openDialog, request, showErrors } from './ui';

const dialog = $('receipt-dialog');
const form = $('receipt-form');
const itemFields = ['product_id', 'qty'];
const maxItems = 50;

let products = [];

const itemRows = () => [...$('items').children];
const isValidQty = (qty) => Number.isInteger(qty) && qty >= 1 && qty <= 1000000;

function fillProductOptions(select) {
    const selected = select.value;
    select.replaceChildren(
        new Option('Pilih barang', ''),
        ...products.map((product) => new Option(`${product.sku} - ${product.name}`, product.id)),
    );
    select.value = products.some((product) => String(product.id) === selected) ? selected : '';
}

// Hanya perkiraan untuk layar. Angka yang tersimpan tetap dihitung server.
function updatePreview() {
    let itemCount = 0;
    let total = 0;

    itemRows().forEach((itemRow) => {
        const productId = itemRow.querySelector('[data-field="product_id"]').value;
        const product = products.find(({ id }) => String(id) === productId);
        const qty = Number(itemRow.querySelector('[data-field="qty"]').value);
        const complete = product && isValidQty(qty);

        itemRow.querySelector('[data-stock-now]').textContent = product ? numberFormat.format(product.stock) : '-';
        itemRow.querySelector('[data-stock-next]').textContent = complete
            ? numberFormat.format(product.stock + qty)
            : '-';

        if (complete) {
            itemCount++;
            total += qty;
        }
    });

    $('receipt-summary').textContent = `${itemCount} barang, total ${numberFormat.format(total)}`;
}

// Id input mengikuti kunci error Laravel, misalnya "items.0.qty".
function numberItemRows() {
    const rows = itemRows();

    rows.forEach((itemRow, index) => {
        itemFields.forEach((field) => {
            const id = `items.${index}.${field}`;
            const input = itemRow.querySelector(`[data-field="${field}"]`);
            input.id = id;
            input.setAttribute('aria-describedby', `${id}-error`);
            itemRow.querySelector(`[data-label="${field}"]`).htmlFor = id;
            itemRow.querySelector(`[data-error="${field}"]`).id = `${id}-error`;
        });

        const removeButton = itemRow.querySelector('[data-remove]');
        removeButton.hidden = rows.length === 1;
        removeButton.setAttribute('aria-label', `Hapus barang ke-${index + 1}`);
    });

    $('add-item').hidden = rows.length >= maxItems;
    updatePreview();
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

function receiptFields() {
    const items = itemRows().flatMap((_, index) => itemFields.map((field) => `items.${index}.${field}`));

    return [...items, 'reference_no', 'note'];
}

function resetForm() {
    form.reset();
    $('items').replaceChildren();
    addItemRow();
    showErrors(receiptFields(), {});
}

function readItems(input) {
    return itemRows().map((_, index) => ({
        product_id: input[`items.${index}.product_id`],
        qty: Number(input[`items.${index}.qty`]),
    }));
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

        if (!isValidQty(qty)) {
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

export function setFormProducts(latestProducts) {
    products = latestProducts;
    form.querySelectorAll('[data-field="product_id"]').forEach(fillProductOptions);
    updatePreview();
}

export function initReceiptForm({ refresh, onReceiptSaved }) {
    handleSubmit(form, receiptFields, {
        validate,
        save: (input) =>
            request('/receipts', {
                method: 'POST',
                body: JSON.stringify({ items: readItems(input), reference_no: input.reference_no, note: input.note }),
            }),
        onSaved: async (receipt) => {
            dialog.close();
            resetForm();
            notify('success', 'Barang masuk berhasil dicatat.');
            await onReceiptSaved(receipt);
        },
        onError: (error) => {
            // Data mungkin sudah tersimpan: perbarui riwayat supaya bisa diperiksa.
            if (!error.status || error.status >= 500) {
                refresh().catch(() => {});
            }

            return false;
        },
    });

    // Menutup pop-up tidak menghapus isian, jadi tidak ada data yang hilang karena salah klik.
    $('open-receipt-form').addEventListener('click', () => {
        openDialog(dialog);
        $('items.0.product_id').focus();
        refresh().catch(() => {});
    });
    $('clear-receipt-form').addEventListener('click', () => {
        resetForm();
        $('items.0.product_id').focus();
    });
    $('add-item').addEventListener('click', () => addItemRow().querySelector('select').focus());
    form.addEventListener('input', updatePreview);

    resetForm();
}
