<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('receipt_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('receipt_id')->index()->constrained('goods_receipts')->restrictOnDelete();
            $table->foreignId('product_id')->index()->constrained()->restrictOnDelete();
            $table->integer('qty');
            $table->bigInteger('stock_before');
            $table->bigInteger('stock_after');
            $table->timestamps();
        });

        DB::statement('ALTER TABLE receipt_items ADD CONSTRAINT receipt_items_qty_check CHECK (qty > 0)');
        DB::statement('ALTER TABLE receipt_items ADD CONSTRAINT receipt_items_stock_after_check CHECK (stock_after = stock_before + qty)');
    }

    public function down(): void
    {
        Schema::dropIfExists('receipt_items');
    }
};
