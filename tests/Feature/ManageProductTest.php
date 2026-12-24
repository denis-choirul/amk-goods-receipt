<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Services\GoodsReceiptService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ManageProductTest extends TestCase
{
    use RefreshDatabase;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        $this->product = Product::where('sku', 'SKU-001')->firstOrFail();
    }

    public function test_creates_product_with_zero_stock(): void
    {
        $this->postJson('/products', ['sku' => 'SKU-006', 'name' => 'Produk F', 'stock' => 99])
            ->assertCreated()
            ->assertJsonPath('sku', 'SKU-006')
            ->assertJsonPath('name', 'Produk F')
            ->assertJsonPath('stock', 0);

        $this->assertDatabaseHas('products', ['sku' => 'SKU-006', 'name' => 'Produk F', 'stock' => 0]);
    }

    public function test_updates_product_without_changing_stock(): void
    {
        $this->putJson("/products/{$this->product->id}", ['sku' => 'SKU-001', 'name' => 'Nama Baru', 'stock' => 99])
            ->assertOk()
            ->assertJsonPath('name', 'Nama Baru')
            ->assertJsonPath('stock', 10);

        $this->assertDatabaseHas('products', ['sku' => 'SKU-001', 'name' => 'Nama Baru', 'stock' => 10]);
    }

    #[DataProvider('invalidInput')]
    public function test_rejects_invalid_input(array $input, array $errors): void
    {
        $this->postJson('/products', $input)->assertUnprocessable()->assertOnlyJsonValidationErrors($errors);
        $this->putJson("/products/{$this->product->id}", $input)->assertUnprocessable()->assertOnlyJsonValidationErrors($errors);

        $this->assertDatabaseCount('products', 5);
        $this->assertDatabaseHas('products', ['sku' => 'SKU-001', 'name' => 'Produk A']);
    }

    public static function invalidInput(): array
    {
        return [
            'kosong' => [['sku' => ' ', 'name' => ''], ['sku' => 'SKU wajib diisi.', 'name' => 'Nama barang wajib diisi.']],
            'terlalu panjang' => [
                ['sku' => str_repeat('a', 256), 'name' => str_repeat('a', 256)],
                ['sku' => 'SKU maksimal 255 karakter.', 'name' => 'Nama barang maksimal 255 karakter.'],
            ],
            'sku terpakai' => [['sku' => 'SKU-002', 'name' => 'X'], ['sku' => 'SKU sudah digunakan.']],
        ];
    }

    public function test_rejects_sku_taken_during_request(): void
    {
        Product::saving(fn () => DB::table('products')->insert(['sku' => 'SKU-006', 'name' => 'Lain']));

        $this->postJson('/products', ['sku' => 'SKU-006', 'name' => 'Produk F'])
            ->assertUnprocessable()
            ->assertOnlyJsonValidationErrors(['sku' => 'SKU sudah digunakan.']);
    }

    public function test_deletes_product_without_history(): void
    {
        $this->deleteJson("/products/{$this->product->id}")->assertNoContent();

        $this->assertDatabaseMissing('products', ['sku' => 'SKU-001']);
    }

    public function test_rejects_deleting_product_with_history(): void
    {
        $service = app(GoodsReceiptService::class);
        $receipt = $service->receive([['product_id' => $this->product->id, 'qty' => 5]], null, null);

        $assertRejected = fn () => $this->deleteJson("/products/{$this->product->id}")
            ->assertConflict()
            ->assertJsonPath('message', 'Barang tidak bisa dihapus karena sudah punya riwayat.');

        $assertRejected();
        $service->void($receipt->id);
        $assertRejected();

        $this->assertDatabaseHas('products', ['sku' => 'SKU-001', 'stock' => 10]);
    }

    public function test_locks_product_before_checking_history(): void
    {
        $queries = [];
        DB::listen(function ($query) use (&$queries) {
            $queries[] = $query->sql;
        });

        $this->deleteJson("/products/{$this->product->id}")->assertNoContent();

        $this->assertStringContainsString('for update', $queries[0]);
        $this->assertStringContainsString('receipt_items', $queries[1]);
    }

    public function test_unknown_product_returns_404(): void
    {
        $this->putJson('/products/999999', ['sku' => 'X', 'name' => 'X'])
            ->assertNotFound()->assertJsonPath('message', 'Barang tidak ditemukan.');
        $this->deleteJson('/products/999999')
            ->assertNotFound()->assertJsonPath('message', 'Barang tidak ditemukan.');
    }
}
