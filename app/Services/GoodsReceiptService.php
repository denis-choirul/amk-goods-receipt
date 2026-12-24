<?php

namespace App\Services;

use App\Models\GoodsReceipt;
use App\Models\Product;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class GoodsReceiptService
{
    /**
     * @param  array<int, array{product_id: int|string, qty: int|string}>  $items
     */
    public function receive(array $items, ?string $referenceNo, ?string $note): GoodsReceipt
    {
        return DB::transaction(function () use ($items, $referenceNo, $note) {
            $products = $this->lockProducts(array_column($items, 'product_id'));

            $receipt = GoodsReceipt::create(['reference_no' => $referenceNo, 'note' => $note]);

            foreach ($items as $item) {
                $product = $products[$item['product_id']]
                    ?? throw new NotFoundHttpException('Barang tidak ditemukan.');

                $stockBefore = $product->stock;
                $stockAfter = $stockBefore + (int) $item['qty'];

                $receipt->items()->create([
                    'product_id' => $product->id,
                    'qty' => (int) $item['qty'],
                    'stock_before' => $stockBefore,
                    'stock_after' => $stockAfter,
                ]);

                $product->update(['stock' => $stockAfter]);
            }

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

            $products = $this->lockProducts($receipt->items->pluck('product_id')->all());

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

    /**
     * Kunci barang urut id supaya dua transaksi tidak saling menunggu (deadlock).
     *
     * @return Collection<int, Product>
     */
    private function lockProducts(array $ids): Collection
    {
        return Product::whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
    }
}
