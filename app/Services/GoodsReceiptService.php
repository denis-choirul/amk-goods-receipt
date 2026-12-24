<?php

namespace App\Services;

use App\Models\GoodsReceipt;
use App\Models\Product;
use Illuminate\Support\Facades\DB;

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
}
