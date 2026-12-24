<?php

namespace Tests\Feature;

use App\Models\GoodsReceipt;
use App\Models\Product;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DatabaseTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_creates_five_products(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseCount('products', 5);
        $this->assertDatabaseHas('products', ['sku' => 'SKU-001', 'name' => 'Produk A', 'stock' => 10]);
    }

    public function test_seeder_can_rerun_without_resetting_stock(): void
    {
        $this->seed(DatabaseSeeder::class);
        Product::where('sku', 'SKU-001')->update(['stock' => 15]);

        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseCount('products', 5);
        $this->assertDatabaseHas('products', ['sku' => 'SKU-001', 'stock' => 15]);
    }

    #[DataProvider('invalidRows')]
    public function test_database_rejects_invalid_rows(string $table, array $row, string $constraint): void
    {
        [$productId, $receiptId] = $this->createReceipt();

        if ($table === 'receipt_items') {
            $row += [
                'receipt_id' => $receiptId, 'product_id' => $productId,
                'qty' => 5, 'stock_before' => 10, 'stock_after' => 15,
            ];
        }

        $this->expectException(QueryException::class);
        $this->expectExceptionMessage($constraint);

        DB::table($table)->insert($row);
    }

    public static function invalidRows(): array
    {
        return [
            'sku ganda' => ['products', ['sku' => 'TEST-1', 'name' => 'X', 'stock' => 0], 'products_sku_unique'],
            'stok negatif' => ['products', ['sku' => 'TEST-2', 'name' => 'X', 'stock' => -1], 'products_stock_check'],
            'referensi ganda' => ['goods_receipts', ['reference_no' => 'REF-1'], 'goods_receipts_reference_no_unique'],
            'status tidak dikenal' => ['goods_receipts', ['status' => 'DRAFT'], 'goods_receipts_status_check'],
            'qty nol' => ['receipt_items', ['qty' => 0, 'stock_after' => 10], 'receipt_items_qty_check'],
            'stok sesudah salah' => ['receipt_items', ['stock_after' => 16], 'receipt_items_stock_after_check'],
            'barang tidak ada' => ['receipt_items', ['product_id' => 999999], 'receipt_items_product_id_foreign'],
        ];
    }

    public function test_reference_no_can_be_null_repeatedly(): void
    {
        GoodsReceipt::create(['reference_no' => null]);
        GoodsReceipt::create(['reference_no' => null]);

        $this->assertDatabaseCount('goods_receipts', 2);
        $this->assertDatabaseHas('goods_receipts', ['status' => GoodsReceipt::POSTED]);
    }

    public function test_used_product_cannot_be_deleted(): void
    {
        [$productId] = $this->createReceipt();

        $this->expectException(QueryException::class);
        $this->expectExceptionMessage('receipt_items_product_id_foreign');

        Product::findOrFail($productId)->delete();
    }

    private function createReceipt(): array
    {
        $product = Product::create(['sku' => 'TEST-1', 'name' => 'Barang uji', 'stock' => 15]);
        $receipt = GoodsReceipt::create(['reference_no' => 'REF-1']);
        $receipt->items()->create([
            'product_id' => $product->id, 'qty' => 5, 'stock_before' => 10, 'stock_after' => 15,
        ]);

        return [$product->id, $receipt->id];
    }
}
