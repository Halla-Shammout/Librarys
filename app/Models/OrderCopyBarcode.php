<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderCopyBarcode extends Model
{
    protected $fillable = [
        'order_barcode_id',
        'order_item_copy_id',
        'token',
        'token_hash',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'token' => 'encrypted',
            'is_active' => 'boolean',
        ];
    }

    public function orderBarcode(): BelongsTo
    {
        return $this->belongsTo(OrderBarcode::class);
    }

    public function orderItemCopy(): BelongsTo
    {
        return $this->belongsTo(OrderItemCopy::class);
    }
}
