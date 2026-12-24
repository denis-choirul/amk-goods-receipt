<?php

namespace App\Services;

use App\Models\GoodsReceipt;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class GoodsReceiptService
{
    public function receive(int $productId, int $qty, ?string $referenceNo, ?string $note): GoodsReceipt
    {
        return DB::transaction(function () use ($productId, $qty, $referenceNo, $note) {
            $product = Product::lockForUpdate()->findOrFail($productId);

            $stockBefore = $product->stock;
            $stockAfter = $stockBefore + $qty;

            $receipt = GoodsReceipt::create(['reference_no' => $referenceNo, 'note' => $note]);
            $receipt->items()->create([
                'product_id' => $product->id,
                'qty' => $qty,
                'stock_before' => $stockBefore,
                'stock_after' => $stockAfter,
            ]);

            $product->update(['stock' => $stockAfter]);

            return $receipt->load('items.product:id,sku,name');
        });
    }

    public function void(int $receiptId): GoodsReceipt
    {
        return DB::transaction(function () use ($receiptId) {
            $receipt = GoodsReceipt::lockForUpdate()->find($receiptId)
                ?? throw new NotFoundHttpException('Transaksi tidak ditemukan.');

            if ($receipt->status === GoodsReceipt::VOID) {
                throw new ConflictHttpException('Transaksi sudah dibatalkan.');
            }

            $products = Product::whereIn('id', $receipt->items->pluck('product_id'))
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach ($receipt->items as $item) {
                $product = $products[$item->product_id];

                if ($product->stock < $item->qty) {
                    throw new ConflictHttpException('Stok tidak cukup untuk membatalkan transaksi.');
                }

                $product->update(['stock' => $product->stock - $item->qty]);
            }

            $receipt->update(['status' => GoodsReceipt::VOID, 'voided_at' => now()]);

            return $receipt->load('items.product:id,sku,name');
        });
    }
}
