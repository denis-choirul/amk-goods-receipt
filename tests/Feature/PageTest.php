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
            ->assertSee('Form Barang Masuk')
            ->assertSee('Daftar Barang')
            ->assertSee('Riwayat Barang Masuk')
            ->assertSee('Master Barang')
            ->assertSee('Ledger Stok')
            ->assertSeeInOrder(['data-menu="master-barang"', 'data-menu="barang-masuk"'], false);
    }
}
