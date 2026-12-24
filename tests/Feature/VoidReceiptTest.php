<?php

namespace Tests\Feature;

use App\Models\GoodsReceipt;
use App\Models\Product;
use App\Services\GoodsReceiptService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;

class VoidReceiptTest extends TestCase
{
    use RefreshDatabase;

    private Product $product;

    private GoodsReceipt $receipt;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        $this->product = Product::where('sku', 'SKU-001')->firstOrFail();
        $this->receipt = app(GoodsReceiptService::class)->receive([['product_id' => $this->product->id, 'qty' => 5]], 'GRN-001', null);
    }

    public function test_voids_receipt(): void
    {
        $this->postJson("/receipts/{$this->receipt->id}/void")
            ->assertOk()
            ->assertJsonPath('id', $this->receipt->id)
            ->assertJsonPath('status', 'VOID')
            ->assertJsonPath('items.0.product.sku', 'SKU-001');

        $this->assertState(stock: 10, status: 'VOID');
        $this->assertNotNull($this->receipt->fresh()->voided_at);
        $this->assertDatabaseCount('receipt_items', 1);
        $this->assertDatabaseHas('receipt_items', ['qty' => 5, 'stock_before' => 10, 'stock_after' => 15]);
    }

    public function test_rejects_second_void(): void
    {
        $this->postJson("/receipts/{$this->receipt->id}/void")->assertOk();

        $this->postJson("/receipts/{$this->receipt->id}/void")
            ->assertConflict()
            ->assertJsonPath('message', 'Transaksi sudah dibatalkan.');

        $this->assertState(stock: 10, status: 'VOID');
    }

    public function test_rejects_void_that_makes_stock_negative(): void
    {
        $this->product->fresh()->update(['stock' => 3]);

        $this->postJson("/receipts/{$this->receipt->id}/void")
            ->assertConflict()
            ->assertJsonPath('message', 'Stok tidak cukup untuk membatalkan transaksi.');

        $this->assertState(stock: 3, status: 'POSTED');
    }

    public function test_voids_all_items_or_none(): void
    {
        $other = Product::where('sku', 'SKU-002')->firstOrFail();
        $receipt = app(GoodsReceiptService::class)->receive([
            ['product_id' => $this->product->id, 'qty' => 2],
            ['product_id' => $other->id, 'qty' => 3],
        ], null, null);

        $other->update(['stock' => 1]);
        $this->postJson("/receipts/{$receipt->id}/void")->assertConflict();
        $this->assertSame(17, $this->product->fresh()->stock);
        $this->assertSame('POSTED', $receipt->fresh()->status);

        $other->update(['stock' => 28]);
        $this->postJson("/receipts/{$receipt->id}/void")->assertOk();
        $this->assertSame(15, $this->product->fresh()->stock);
        $this->assertSame(25, $other->fresh()->stock);
    }

    public function test_voided_reference_stays_used(): void
    {
        $this->postJson("/receipts/{$this->receipt->id}/void")->assertOk();

        $this->postJson('/receipts', [
            'items' => [['product_id' => $this->product->id, 'qty' => 5]],
            'reference_no' => 'GRN-001',
        ])
            ->assertUnprocessable()
            ->assertOnlyJsonValidationErrors('reference_no');
    }

    public function test_unknown_receipt_returns_404(): void
    {
        // Pesan dicek agar 404 karena route tidak ada tidak ikut lolos.
        $this->postJson('/receipts/999999/void')
            ->assertNotFound()
            ->assertJsonPath('message', 'Transaksi tidak ditemukan.');
    }

    public function test_rolls_back_when_status_update_fails(): void
    {
        GoodsReceipt::updating(fn () => throw new RuntimeException('Gagal mengubah status'));

        $this->postJson("/receipts/{$this->receipt->id}/void")->assertInternalServerError();

        $this->assertState(stock: 15, status: 'POSTED');
    }

    public function test_locks_receipt_then_products(): void
    {
        $locks = [];
        DB::listen(function ($query) use (&$locks) {
            if (str_contains($query->sql, 'for update')) {
                $locks[] = $query->sql;
            }
        });

        app(GoodsReceiptService::class)->void($this->receipt->id);

        $this->assertCount(2, $locks);
        $this->assertStringContainsString('from "goods_receipts"', $locks[0]);
        $this->assertStringContainsString('from "products"', $locks[1]);
        $this->assertStringContainsString('order by "id"', $locks[1]);
    }

    private function assertState(int $stock, string $status): void
    {
        $this->assertSame($stock, $this->product->fresh()->stock);
        $this->assertSame($status, $this->receipt->fresh()->status);
    }
}
