<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $products = [
            ['SKU-001', 'Produk A', 10],
            ['SKU-002', 'Produk B', 25],
            ['SKU-003', 'Produk C', 0],
            ['SKU-004', 'Produk D', 50],
            ['SKU-005', 'Produk E', 100],
        ];

        foreach ($products as [$sku, $name, $stock]) {
            Product::firstOrCreate(['sku' => $sku], ['name' => $name, 'stock' => $stock]);
        }
    }
}
