const $ = (id) => document.getElementById(id);

const form = $('receipt-form');
const submitButton = $('submit-button');
const fields = ['product_id', 'qty', 'reference_no', 'note'];

const numberFormat = new Intl.NumberFormat('id-ID');
const dateFormat = new Intl.DateTimeFormat('id-ID', { dateStyle: 'medium', timeStyle: 'short' });

let currentPage = 1;
let lastRefresh = 0;

async function request(url, options = {}) {
    const response = await fetch(url, {
        ...options,
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
        },
    });
    const body = await response.json().catch(() => null);

    if (!response.ok) {
        throw Object.assign(new Error(`HTTP ${response.status}`), { status: response.status, body });
    }

    return body;
}

function notify(type, message) {
    const colors = {
        success: 'border-green-300 bg-green-50 text-green-900',
        warning: 'border-amber-300 bg-amber-50 text-amber-900',
        error: 'border-red-300 bg-red-50 text-red-900',
    };
    const box = document.createElement('p');
    box.className = `rounded-md border px-4 py-3 text-sm ${colors[type]}`;
    box.textContent = message;
    $('notification').replaceChildren(box);
}

function notifyFailure(error) {
    if (error.status === 419) {
        notify('error', 'Sesi berakhir. Muat ulang halaman lalu coba lagi.');
    } else if (error.status >= 400 && error.status < 500) {
        notify('error', 'Permintaan ditolak. Muat ulang halaman lalu coba lagi.');
    } else {
        notify('error', 'Gagal menghubungi server. Periksa riwayat sebelum mencoba lagi.');
    }
}

function cell(text, className = 'py-2 pr-4') {
    const td = document.createElement('td');
    td.className = className;
    td.textContent = text;

    return td;
}

function row(...cells) {
    const tr = document.createElement('tr');
    tr.className = 'align-top';
    tr.append(...cells);

    return tr;
}

function statusCell(status) {
    const badge = document.createElement('span');
    const color = status === 'POSTED' ? 'bg-green-100 text-green-800' : 'bg-slate-200 text-slate-700';
    badge.className = `rounded-full px-2 py-0.5 text-xs font-medium ${color}`;
    badge.textContent = status;

    const td = cell('');
    td.append(badge);

    return td;
}

function actionCell(receipt) {
    const td = cell('', 'py-2 whitespace-nowrap');

    if (receipt.status === 'POSTED') {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'font-medium text-red-700 hover:underline disabled:cursor-not-allowed disabled:opacity-50';
        button.textContent = 'Batalkan (Void)';
        button.addEventListener('click', () => voidReceipt(receipt, button));
        td.append(button);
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
    select.value = selected;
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

function showErrors(errors) {
    fields.forEach((field) => {
        $(`${field}-error`).textContent = errors[field]?.[0] ?? '';
        $(field).setAttribute('aria-invalid', String(Boolean(errors[field])));
    });

    const firstInvalid = fields.find((field) => errors[field]);
    if (firstInvalid) {
        $(firstInvalid).focus();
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

function setSaving(saving) {
    $('receipt-fields').disabled = saving;
    submitButton.disabled = saving;
    submitButton.textContent = saving ? 'Menyimpan...' : 'Simpan';
}

form.addEventListener('submit', async (event) => {
    event.preventDefault();
    if (submitButton.disabled) {
        return;
    }

    const input = Object.fromEntries(fields.map((field) => [field, $(field).value.trim()]));
    const errors = validate(input);
    showErrors(errors);
    if (Object.keys(errors).length > 0) {
        notify('error', 'Data belum tersimpan. Periksa kembali isian form.');
        return;
    }

    setSaving(true);

    try {
        await request('/receipts', { method: 'POST', body: JSON.stringify({ ...input, qty: Number(input.qty) }) });
        form.reset();
        notify('success', 'Barang masuk berhasil dicatat.');
        await refreshAfterSave(1);
    } catch (error) {
        // Aktifkan form dulu supaya input yang salah bisa menerima fokus.
        setSaving(false);
        if (error.status === 422 && error.body?.errors) {
            showErrors(error.body.errors);
            notify('error', 'Data belum tersimpan. Periksa kembali isian form.');
        } else {
            notifyFailure(error);
        }
    } finally {
        setSaving(false);
    }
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

async function openPage(page) {
    try {
        await refresh(page);
    } catch {
        notify('error', 'Gagal memuat data. Coba lagi atau muat ulang halaman.');
    }
}

$('previous-page').addEventListener('click', () => openPage(currentPage - 1));
$('next-page').addEventListener('click', () => openPage(currentPage + 1));

// Firefox mempertahankan status nonaktif saat halaman dimuat ulang.
setSaving(false);
openPage(1);
