import { $, badge, cell, dateFormat, notify, notifyFailure, numberFormat, renderPager, request, row, statusCell } from './ui';

let productId = null;
let ledgerPage = 1;
let lastRequest = 0;

function renderProduct(product) {
    $('detail-title').textContent = `${product.sku} - ${product.name}`;
    $('detail-stock-info').replaceChildren(
        product.stock > 0
            ? badge('Tersedia', 'bg-green-100 text-green-800')
            : badge('Habis', 'bg-red-100 text-red-800'),
    );
    $('detail-opening').textContent = numberFormat.format(product.opening_stock);
    $('detail-posted').textContent = `+${numberFormat.format(product.posted_qty)}`;
    $('detail-stock').textContent = numberFormat.format(product.stock);
    $('detail-void').textContent = numberFormat.format(product.void_qty);
}

function renderLedger(page) {
    const numeric = 'py-2 pr-4 text-right tabular-nums';
    const rows = page.data.map((item) => {
        const status = statusCell(item.receipt.status);
        if (item.receipt.voided_at) {
            const voidedAt = document.createElement('div');
            voidedAt.className = 'mt-1 text-xs whitespace-nowrap text-slate-600';
            voidedAt.textContent = `Dibatalkan ${dateFormat.format(new Date(item.receipt.voided_at))}`;
            status.append(voidedAt);
        }

        return row(
            cell(dateFormat.format(new Date(item.receipt.created_at)), 'py-2 pr-4 whitespace-nowrap'),
            cell(item.receipt.reference_no ?? '-', 'py-2 pr-4 max-w-48 break-words'),
            cell(`+${numberFormat.format(item.qty)}`, numeric),
            cell(numberFormat.format(item.stock_before), numeric),
            cell(numberFormat.format(item.stock_after), numeric),
            cell(item.receipt.note ?? '-', 'py-2 pr-4 max-w-64 break-words whitespace-pre-line'),
            status,
        );
    });

    if (rows.length === 0) {
        const empty = cell('Belum ada riwayat untuk barang ini.', 'py-6 text-center text-slate-600');
        empty.colSpan = 7;
        rows.push(row(empty));
    }

    $('ledger').replaceChildren(...rows);
    renderPager('ledger', page);
    ledgerPage = page.current_page;
}

async function load(page) {
    const id = ++lastRequest;

    try {
        const [product, ledger] = await Promise.all([
            request(`/products/${productId}`),
            request(`/products/${productId}/ledger?page=${page}`),
        ]);

        // Abaikan respons lama jika pengguna sudah membuka barang atau halaman lain.
        if (id === lastRequest) {
            renderProduct(product);
            renderLedger(ledger);
            $('detail-content').hidden = false;
        }
    } catch (error) {
        if (id !== lastRequest) {
            return;
        }
        if ($('detail-content').hidden) {
            $('detail-title').textContent = 'Detail barang tidak bisa ditampilkan';
        }
        if (error.status === 404) {
            notify('error', error.body?.message ?? 'Barang tidak ditemukan.');
        } else if (error.status) {
            notifyFailure(error);
        } else {
            notify('error', 'Gagal memuat data. Coba lagi atau muat ulang halaman.');
        }
    }
}

export function openProductDetail(id) {
    productId = id;
    $('detail-content').hidden = true;
    $('detail-stock-info').replaceChildren();
    $('detail-title').textContent = 'Memuat...';
    load(1);
}

export function closeProductDetail() {
    lastRequest++;
}

$('ledger-previous').addEventListener('click', () => load(ledgerPage - 1));
$('ledger-next').addEventListener('click', () => load(ledgerPage + 1));
