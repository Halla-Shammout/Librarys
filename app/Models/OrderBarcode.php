<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OrderBarcode extends Model
{
    protected $fillable = [
        'order_id',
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

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function copyBarcodes(): HasMany
    {
        return $this->hasMany(OrderCopyBarcode::class);
    }
}
