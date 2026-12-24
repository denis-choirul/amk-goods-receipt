import { $, cell, dateFormat, notify, notifyFailure, numberFormat, openDialog, productCell, request, row, statusBadge } from './ui';

const dialog = $('receipt-detail-dialog');

let receipt = null;
let refresh;
let refreshAfterSave;

export function openReceiptDetail(selected) {
    receipt = selected;

    $('receipt-detail-reference').textContent = receipt.reference_no ?? 'Tanpa nomor referensi';
    $('receipt-detail-status').replaceChildren(statusBadge(receipt.status));
    $('receipt-detail-time').textContent = dateFormat.format(new Date(receipt.created_at));
    $('receipt-detail-voided').textContent = receipt.voided_at
        ? `Dibatalkan ${dateFormat.format(new Date(receipt.voided_at))}`
        : '';
    $('receipt-detail-note').textContent = receipt.note ?? '-';

    const numeric = 'py-2 pr-4 text-right tabular-nums';
    $('receipt-detail-items').replaceChildren(
        ...receipt.items.map((item) =>
            row(
                productCell(item.product.id, `${item.product.sku} - ${item.product.name}`, 'py-2 pr-4 min-w-40'),
                cell(`+${numberFormat.format(item.qty)}`, numeric),
                cell(numberFormat.format(item.stock_before), numeric),
                cell(numberFormat.format(item.stock_after), numeric),
            ),
        ),
    );

    $('void-receipt').hidden = receipt.status !== 'POSTED';
    openDialog(dialog);
}

async function voidReceipt() {
    const { id, reference_no: referenceNo } = receipt;
    const label = referenceNo ? `transaksi ${referenceNo}` : 'transaksi ini';
    if (!confirm(`Batalkan ${label}? Stok akan dikurangi dan pembatalan tidak bisa diurungkan.`)) {
        return;
    }

    const button = $('void-receipt');
    button.disabled = true;

    try {
        await request(`/receipts/${id}/void`, { method: 'POST' });
        dialog.close();
        notify('success', 'Transaksi berhasil dibatalkan.');
        await refreshAfterSave();
    } catch (error) {
        if (error.status === 409) {
            dialog.close();
            notify('error', error.body.message);
        } else {
            notifyFailure(error);
        }
        await refresh().catch(() => {});
    } finally {
        button.disabled = false;
    }
}

export function initReceiptDetail(callbacks) {
    ({ refresh, refreshAfterSave } = callbacks);
    $('void-receipt').addEventListener('click', voidReceipt);
    // Firefox mempertahankan status nonaktif saat halaman dimuat ulang.
    $('void-receipt').disabled = false;
}
