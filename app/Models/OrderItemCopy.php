<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

class OrderItemCopy extends Model
{
    use HasFactory;

    protected $fillable = [
        'library_id',
        'order_item_id',
        'book_copy_id',
        'status',
        'reserved_at',
        'borrowed_at',
        'due_at',
        'returned_at',
        'lost_at',
        'return_condition',
        'deposit_amount_snapshot',
        'deposit_status',
        'deposit_refunded_at',
        'deposit_refunded_by',
        'late_fee_amount',
        'late_fee_status',
        'late_fee_paid_at',
        'late_fee_confirmed_by',
    ];

    protected function casts(): array
    {
        return [
            'reserved_at' => 'datetime',
            'borrowed_at' => 'datetime',
            'due_at' => 'datetime',
            'returned_at' => 'datetime',
            'lost_at' => 'datetime',
            'deposit_amount_snapshot' => 'decimal:2',
            'deposit_refunded_at' => 'datetime',
            'late_fee_amount' => 'decimal:2',
            'late_fee_paid_at' => 'datetime',
        ];
    }

    public function orderItem()
    {
        return $this->belongsTo(OrderItem::class);
    }

    public function bookCopy()
    {
        return $this->belongsTo(BookCopy::class);
    }

    public function depositRefundedBy()
    {
        return $this->belongsTo(User::class, 'deposit_refunded_by');
    }

    public function lateFeeConfirmedBy()
    {
        return $this->belongsTo(User::class, 'late_fee_confirmed_by');
    }

    public function copyBarcode(): HasOne
    {
        return $this->hasOne(OrderCopyBarcode::class);
    }
}
