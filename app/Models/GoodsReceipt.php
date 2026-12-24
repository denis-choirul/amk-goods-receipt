<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GoodsReceipt extends Model
{
    public const POSTED = 'POSTED';

    public const VOID = 'VOID';

    protected $fillable = ['reference_no', 'note', 'status', 'voided_at'];

    protected $attributes = ['status' => self::POSTED];

    protected function casts(): array
    {
        return ['voided_at' => 'datetime'];
    }

    public function items(): HasMany
    {
        return $this->hasMany(ReceiptItem::class, 'receipt_id')->orderBy('id');
    }
}
