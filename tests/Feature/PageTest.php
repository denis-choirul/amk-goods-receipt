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
            ->assertSee('Stok Barang')
            ->assertSee('Riwayat')
            ->assertSee('Master Barang');
    }
}
