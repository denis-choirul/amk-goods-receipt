<?php

namespace Tests\Feature;

use App\Models\GoodsReceipt;
use App\Models\Product;
use App\Models\ReceiptItem;
use App\Services\GoodsReceiptService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class ReceiveGoodsTest extends TestCase
{
    use RefreshDatabase;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        $this->product = Product::where('sku', 'SKU-001')->firstOrFail();
    }

    public function test_receives_goods(): void
    {
        $this->receive(['reference_no' => 'GRN-001', 'note' => 'Kiriman pagi'])
            ->assertCreated()
            ->assertJsonPath('reference_no', 'GRN-001')
            ->assertJsonPath('note', 'Kiriman pagi')
            ->assertJsonPath('status', 'POSTED')
            ->assertJsonPath('items.0.qty', 5)
            ->assertJsonPath('items.0.stock_before', 10)
            ->assertJsonPath('items.0.stock_after', 15)
            ->assertJsonPath('items.0.product.sku', 'SKU-001');

        $this->assertState(stock: 15, receipts: 1);
        $this->assertDatabaseHas('receipt_items', ['qty' => 5, 'stock_before' => 10, 'stock_after' => 15]);
    }

    public function test_receives_multiple_items_in_one_receipt(): void
    {
        $other = Product::where('sku', 'SKU-002')->firstOrFail();

        // Barang ber-id lebih besar dikirim dulu: urutan input dipertahankan.
        $this->receive(['items' => [
            ['product_id' => $other->id, 'qty' => 3],
            ['product_id' => $this->product->id, 'qty' => 5],
        ]])
            ->assertCreated()
            ->assertJsonCount(2, 'items')
            ->assertJsonPath('items.0.product.sku', 'SKU-002')
            ->assertJsonPath('items.0.stock_before', 25)
            ->assertJsonPath('items.0.stock_after', 28)
            ->assertJsonPath('items.1.product.sku', 'SKU-001')
            ->assertJsonPath('items.1.stock_after', 15);

        $this->assertSame(28, $other->fresh()->stock);
        $this->assertSame(15, $this->product->fresh()->stock);
        $this->assertDatabaseCount('goods_receipts', 1);
    }

    public function test_one_invalid_item_rejects_whole_receipt(): void
    {
        $other = Product::where('sku', 'SKU-002')->firstOrFail();

        $this->receive(['items' => [
            ['product_id' => $this->product->id, 'qty' => 5],
            ['product_id' => $other->id, 'qty' => 0],
        ]])->assertUnprocessable()->assertOnlyJsonValidationErrors('items.1.qty');

        $this->assertState(stock: 10, receipts: 0);
    }

    public function test_rejects_same_product_twice(): void
    {
        $item = ['product_id' => $this->product->id, 'qty' => 5];

        $this->receive(['items' => [$item, $item]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['items.1.product_id' => 'Barang yang sama tidak boleh dipilih dua kali.']);

        $this->assertState(stock: 10, receipts: 0);
    }

    #[DataProvider('invalidItems')]
    public function test_rejects_invalid_item_list(mixed $items): void
    {
        $this->receive(['items' => $items])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['items' => 'Isi 1 sampai 50 barang.']);
    }

    public static function invalidItems(): array
    {
        return [[null], [[]], ['teks'], [array_fill(0, 51, ['product_id' => 1, 'qty' => 1])]];
    }

    public function test_rolls_back_all_items_when_last_one_fails(): void
    {
        $other = Product::where('sku', 'SKU-002')->firstOrFail();
        ReceiptItem::creating(function (ReceiptItem $item) use ($other) {
            throw_if($item->product_id === $other->id, new RuntimeException('Gagal di item kedua'));
        });

        $this->receive(['items' => [
            ['product_id' => $this->product->id, 'qty' => 5],
            ['product_id' => $other->id, 'qty' => 3],
        ]])->assertInternalServerError();

        $this->assertState(stock: 10, receipts: 0);
    }

    #[DataProvider('invalidQty')]
    public function test_rejects_invalid_qty(mixed $qty): void
    {
        $this->receive(['items' => [['product_id' => $this->product->id, 'qty' => $qty]]])
            ->assertUnprocessable()
            ->assertOnlyJsonValidationErrors(['items.0.qty' => 'Jumlah harus berupa bilangan bulat 1 sampai 1.000.000.']);

        $this->assertState(stock: 10, receipts: 0);
    }

    public static function invalidQty(): array
    {
        return [[0], [-3], [1.5], ['abc'], [1000001], [null]];
    }

    #[DataProvider('missingProduct')]
    public function test_rejects_missing_product(mixed $productId): void
    {
        $this->receive(['items' => [['product_id' => $productId, 'qty' => 5]]])
            ->assertUnprocessable()
            ->assertOnlyJsonValidationErrors(['items.0.product_id' => 'Pilih barang yang tersedia.']);

        $this->assertState(stock: 10, receipts: 0);
    }

    public static function missingProduct(): array
    {
        return [[null], [999999]];
    }

    public function test_rejects_used_reference(): void
    {
        $this->receive(['reference_no' => 'GRN-001'])->assertCreated();

        $this->receive(['reference_no' => 'GRN-001'])
            ->assertUnprocessable()
            ->assertOnlyJsonValidationErrors(['reference_no' => 'Nomor referensi sudah digunakan.']);

        $this->assertState(stock: 15, receipts: 1);
    }

    public function test_rejects_reference_taken_during_request(): void
    {
        GoodsReceipt::creating(fn () => DB::table('goods_receipts')->insert(['reference_no' => 'GRN-001']));

        $this->receive(['reference_no' => 'GRN-001'])
            ->assertUnprocessable()
            ->assertOnlyJsonValidationErrors(['reference_no' => 'Nomor referensi sudah digunakan.']);

        $this->assertState(stock: 10, receipts: 0);
    }

    public function test_blank_references_are_not_duplicates(): void
    {
        $this->receive(['reference_no' => '  '])->assertCreated()->assertJsonPath('reference_no', null);
        $this->receive(['reference_no' => '  '])->assertCreated()->assertJsonPath('reference_no', null);

        $this->assertState(stock: 20, receipts: 2);
    }

    public function test_rejects_too_long_text(): void
    {
        $this->receive(['reference_no' => str_repeat('a', 256), 'note' => str_repeat('a', 1001)])
            ->assertUnprocessable()
            ->assertOnlyJsonValidationErrors([
                'reference_no' => 'Nomor referensi maksimal 255 karakter.',
                'note' => 'Catatan maksimal 1000 karakter.',
            ]);
    }

    public function test_rolls_back_when_item_fails(): void
    {
        ReceiptItem::creating(fn () => throw new RuntimeException('Gagal mencatat riwayat'));

        $this->receive()->assertInternalServerError();

        $this->assertState(stock: 10, receipts: 0);
    }

    public function test_rolls_back_when_stock_update_fails(): void
    {
        Product::updating(fn () => throw new RuntimeException('Gagal mengubah stok'));

        $this->receive()->assertInternalServerError();

        $this->assertState(stock: 10, receipts: 0);
    }

    public function test_locks_product_before_reading_stock(): void
    {
        $queries = [];
        DB::listen(function ($query) use (&$queries) {
            if (str_contains($query->sql, 'from "products"')) {
                $queries[] = $query->sql;
            }
        });

        app(GoodsReceiptService::class)->receive([['product_id' => $this->product->id, 'qty' => 5]], null, null);

        $this->assertStringContainsString('order by "id" asc for update', $queries[0]);
    }

    public function test_lists_products_and_latest_receipts_first(): void
    {
        $this->receive(['reference_no' => 'GRN-001']);
        $this->receive(['reference_no' => 'GRN-002']);

        $this->getJson('/products')
            ->assertOk()
            ->assertJsonCount(5)
            ->assertExactJsonStructure(['*' => ['id', 'sku', 'name', 'stock']])
            ->assertJsonPath('0.sku', 'SKU-001')
            ->assertJsonPath('0.stock', 20);

        $this->getJson('/receipts')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.reference_no', 'GRN-002')
            ->assertJsonPath('data.1.reference_no', 'GRN-001')
            ->assertJsonStructure(['data' => ['*' => [
                'id', 'reference_no', 'note', 'status', 'voided_at', 'created_at',
                'items' => ['*' => ['id', 'qty', 'stock_before', 'stock_after', 'product' => ['id', 'sku', 'name']]],
            ]]]);
    }

    public function test_paginates_receipts(): void
    {
        foreach (range(1, 11) as $number) {
            $this->receive(['reference_no' => "GRN-{$number}"])->assertCreated();
        }

        $this->getJson('/receipts')->assertJsonCount(10, 'data')->assertJsonPath('last_page', 2);
        $this->getJson('/receipts?page=2')
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.reference_no', 'GRN-1');
    }

    private function receive(array $input = []): TestResponse
    {
        return $this->postJson('/receipts', $input + ['items' => [['product_id' => $this->product->id, 'qty' => 5]]]);
    }

    private function assertState(int $stock, int $receipts): void
    {
        $this->assertSame($stock, $this->product->fresh()->stock);
        $this->assertDatabaseCount('goods_receipts', $receipts);
        $this->assertDatabaseCount('receipt_items', $receipts);
    }
}
