<?php

namespace App\Models;

use App\Enums\OrderStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'library_id',
        'branch_id',
        'borrower_id',
        'status',
        'late_fee_per_day_snapshot',
        'payment_status',
        'payment_confirmed_at',
        'payment_confirmed_by',
        'prepared_at',
        'ready_for_pickup_at',
        'received_at',
        'completed_at',
        'rejected_at',
        'rejection_reason',
        'cancelled_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'late_fee_per_day_snapshot' => 'decimal:2',
            'payment_confirmed_at' => 'datetime',
            'prepared_at' => 'datetime',
            'ready_for_pickup_at' => 'datetime',
            'received_at' => 'datetime',
            'completed_at' => 'datetime',
            'rejected_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function library()
    {
        return $this->belongsTo(Library::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function borrower()
    {
        return $this->belongsTo(User::class, 'borrower_id');
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function paymentConfirmedBy()
    {
        return $this->belongsTo(User::class, 'payment_confirmed_by');
    }

    public function orderBarcode(): HasOne
    {
        return $this->hasOne(OrderBarcode::class);
    }
}
