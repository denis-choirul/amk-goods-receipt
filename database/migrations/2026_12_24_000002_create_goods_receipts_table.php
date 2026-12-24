<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('goods_receipts', function (Blueprint $table) {
            $table->id();
            $table->string('reference_no')->nullable()->unique();
            $table->text('note')->nullable();
            $table->string('status')->default('POSTED');
            $table->timestamp('voided_at')->nullable();
            $table->timestamps();
        });

        DB::statement("ALTER TABLE goods_receipts ADD CONSTRAINT goods_receipts_status_check CHECK (status IN ('POSTED', 'VOID'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('goods_receipts');
    }
};
