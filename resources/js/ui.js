export const $ = (id) => document.getElementById(id);

export const numberFormat = new Intl.NumberFormat('id-ID');
export const dateFormat = new Intl.DateTimeFormat('id-ID', { dateStyle: 'medium', timeStyle: 'short' });

export async function request(url, options = {}) {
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

export function notify(type, message) {
    const colors = {
        success: 'border-green-300 bg-green-50 text-green-900',
        warning: 'border-amber-300 bg-amber-50 text-amber-900',
        error: 'border-red-300 bg-red-50 text-red-900',
    };
    const box = document.createElement('p');
    box.className = `rounded-md border px-4 py-3 text-sm ${colors[type]}`;
    box.textContent = message;
    // Halaman di belakang pop-up tidak bisa dibaca, jadi pesannya tampil di dalam pop-up.
    const target = document.querySelector('dialog[open] [data-notification]') ?? $('notification');
    target.replaceChildren(box);
}

// Buka pop-up tanpa pesan lama dari pemakaian sebelumnya.
export function openDialog(dialog) {
    dialog.querySelector('[data-notification]').replaceChildren();
    $('notification').replaceChildren();
    dialog.showModal();
}

export function notifyFailure(error) {
    if (error.status === 419) {
        notify('error', 'Sesi berakhir. Muat ulang halaman lalu coba lagi.');
    } else if (error.status >= 400 && error.status < 500) {
        notify('error', 'Permintaan ditolak. Muat ulang halaman lalu coba lagi.');
    } else if (error.status >= 500) {
        notify('error', 'Terjadi kesalahan di server. Periksa daftar terbaru sebelum mencoba lagi.');
    } else {
        notify('error', 'Gagal menghubungi server. Periksa daftar terbaru sebelum mencoba lagi.');
    }
}

export function cell(text, className = 'py-2 pr-4') {
    const td = document.createElement('td');
    td.className = className;
    td.textContent = text;

    return td;
}

export function row(...cells) {
    const tr = document.createElement('tr');
    tr.className = 'align-top';
    tr.append(...cells);

    return tr;
}

export function actionButton(text, className, onClick) {
    const button = document.createElement('button');
    button.type = 'button';
    button.className = `font-medium hover:underline disabled:cursor-not-allowed disabled:opacity-50 ${className}`;
    button.textContent = text;
    button.addEventListener('click', () => onClick(button));

    return button;
}

export function badge(text, color) {
    const span = document.createElement('span');
    span.className = `rounded-full px-2 py-0.5 text-xs font-medium ${color}`;
    span.textContent = text;

    return span;
}

// Seluruh baris bisa diklik, kecuali tautan dan tombol di dalamnya.
export function clickableRow(tr, highlighted, onClick) {
    tr.classList.add('cursor-pointer', highlighted ? 'bg-green-50' : 'hover:bg-slate-50');
    tr.addEventListener('click', (event) => {
        if (!event.target.closest('a, button')) {
            onClick();
        }
    });

    return tr;
}

export function statusBadge(status) {
    return badge(status, status === 'POSTED' ? 'bg-green-100 text-green-800' : 'bg-slate-200 text-slate-700');
}

export function statusCell(status, className) {
    const td = cell('', className);
    td.append(statusBadge(status));

    return td;
}

// Sel berisi tautan ke halaman detail barang.
export function productCell(id, text, className) {
    const link = document.createElement('a');
    link.href = `#barang-${id}`;
    link.className = 'font-medium text-blue-700 hover:underline';
    link.textContent = text;

    const td = cell('', className);
    td.append(link);

    return td;
}

export function renderPager(name, page) {
    $(`${name}-page`).textContent = `Halaman ${page.current_page} dari ${page.last_page}`;
    $(`${name}-previous`).disabled = page.current_page <= 1;
    $(`${name}-next`).disabled = page.current_page >= page.last_page;
}

export function showErrors(fields, errors) {
    fields.forEach((field) => {
        $(`${field}-error`).textContent = errors[field]?.[0] ?? '';
        $(field).setAttribute('aria-invalid', String(Boolean(errors[field])));
    });

    const firstInvalid = fields.find((field) => errors[field]);
    if (firstInvalid) {
        $(firstInvalid).focus();
    }
}

function notifyInvalid(errors) {
    notify('error', `Data belum tersimpan. ${[...new Set(Object.values(errors).flat())].join(' ')}`);
}

export function setSaving(form, saving) {
    const button = form.querySelector('[type="submit"]');
    form.querySelector('fieldset').disabled = saving;
    button.disabled = saving;
    button.textContent = saving ? 'Menyimpan...' : 'Simpan';
}

// Alur bersama semua form: validasi, kunci form selama request, lalu tampilkan hasilnya.
// `fieldNames` berupa fungsi karena jumlah input bisa berubah, misalnya baris barang.
export function handleSubmit(form, fieldNames, { validate, save, onSaved, onError }) {
    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (form.querySelector('[type="submit"]').disabled) {
            return;
        }

        const fields = fieldNames();
        const input = Object.fromEntries(fields.map((field) => [field, $(field).value.trim()]));
        const errors = validate(input);
        showErrors(fields, errors);
        if (Object.keys(errors).length > 0) {
            notifyInvalid(errors);
            return;
        }

        setSaving(form, true);

        try {
            await onSaved(await save(input));
        } catch (error) {
            // Aktifkan form dulu supaya input yang salah bisa menerima fokus.
            setSaving(form, false);
            if (error.status === 422 && error.body?.errors) {
                showErrors(fields, error.body.errors);
                notifyInvalid(error.body.errors);
            } else if (!(await onError?.(error))) {
                notifyFailure(error);
            }
        } finally {
            setSaving(form, false);
        }
    });

    // Firefox mempertahankan status nonaktif saat halaman dimuat ulang.
    setSaving(form, false);
}
