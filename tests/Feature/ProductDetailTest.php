<?php

namespace Tests\Feature;

use App\Models\GoodsReceipt;
use App\Models\Product;
use App\Services\GoodsReceiptService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductDetailTest extends TestCase
{
    use RefreshDatabase;

    private Product $product;

    private Product $other;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        $this->product = Product::where('sku', 'SKU-001')->firstOrFail();
        $this->other = Product::where('sku', 'SKU-002')->firstOrFail();
    }

    public function test_shows_stock_summary_that_adds_up(): void
    {
        $this->receive('GRN-001', 5);
        app(GoodsReceiptService::class)->void($this->receive('GRN-002', 3)->id);
        $this->receive('GRN-003', 2);

        $this->getJson("/products/{$this->product->id}")
            ->assertOk()
            ->assertExactJson([
                'id' => $this->product->id,
                'sku' => 'SKU-001',
                'name' => 'Produk A',
                'stock' => 17,
                'opening_stock' => 10,
                'posted_qty' => 7,
                'void_qty' => 3,
            ]);
    }

    public function test_shows_product_without_history(): void
    {
        $this->getJson("/products/{$this->product->id}")
            ->assertOk()
            ->assertJson(['stock' => 10, 'opening_stock' => 10, 'posted_qty' => 0, 'void_qty' => 0]);

        $this->getJson("/products/{$this->product->id}/ledger")->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_ledger_lists_only_this_product_latest_first(): void
    {
        $this->receive('GRN-001', 5);
        $voided = $this->receive('GRN-002', 3);
        app(GoodsReceiptService::class)->void($voided->id);

        $this->getJson("/products/{$this->product->id}/ledger")
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.qty', 3)
            ->assertJsonPath('data.0.stock_before', 15)
            ->assertJsonPath('data.0.stock_after', 18)
            ->assertJsonPath('data.0.receipt.reference_no', 'GRN-002')
            ->assertJsonPath('data.0.receipt.status', 'VOID')
            ->assertJsonPath('data.1.receipt.reference_no', 'GRN-001')
            ->assertJsonPath('data.1.receipt.status', 'POSTED')
            ->assertJsonStructure(['data' => ['*' => [
                'id', 'qty', 'stock_before', 'stock_after',
                'receipt' => ['id', 'reference_no', 'note', 'status', 'voided_at', 'created_at'],
            ]]]);
    }

    public function test_paginates_ledger(): void
    {
        foreach (range(1, 11) as $number) {
            $this->receive("GRN-{$number}", 1);
        }

        $this->getJson("/products/{$this->product->id}/ledger")
            ->assertJsonCount(10, 'data')
            ->assertJsonPath('last_page', 2);
        $this->getJson("/products/{$this->product->id}/ledger?page=2")
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.receipt.reference_no', 'GRN-1');
    }

    public function test_unknown_product_returns_404(): void
    {
        foreach (['/products/999999', '/products/999999/ledger'] as $url) {
            $this->getJson($url)->assertNotFound()->assertJsonPath('message', 'Barang tidak ditemukan.');
        }
    }

    // Setiap dokumen juga memuat barang lain, untuk membuktikan datanya tidak tercampur.
    private function receive(string $referenceNo, int $qty): GoodsReceipt
    {
        return app(GoodsReceiptService::class)->receive([
            ['product_id' => $this->product->id, 'qty' => $qty],
            ['product_id' => $this->other->id, 'qty' => 100],
        ], $referenceNo, null);
    }
}
