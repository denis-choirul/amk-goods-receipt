<?php

namespace Tests\Feature;

use Tests\TestCase;

class PageTest extends TestCase
{
    public function test_shows_goods_receipt_page(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('<meta name="csrf-token"', false)
            ->assertSee('Barang Masuk')
            ->assertSee('Catat Barang Masuk')
            ->assertSee('Detail Transaksi')
            ->assertDontSee('Form Barang Masuk')
            ->assertSee('Daftar Barang')
            ->assertSee('Riwayat Barang Masuk')
            ->assertSee('Master Barang')
            ->assertSee('id="open-product-form"', false)
            ->assertSee('<dialog id="product-dialog"', false)
            ->assertSee('Ledger Stok')
            ->assertSeeInOrder(['data-menu="master-barang"', 'data-menu="barang-masuk"'], false);
    }
}
