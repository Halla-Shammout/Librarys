<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OrderItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'library_id',
        'order_id',
        'book_id',
        'quantity',
        'borrow_days',
        'borrowing_fee_per_book_snapshot',
        'deposit_amount_per_copy_snapshot',
    ];

    protected function casts(): array
    {
        return [
            'borrowing_fee_per_book_snapshot' => 'decimal:2',
            'deposit_amount_per_copy_snapshot' => 'decimal:2',
        ];
    }

    public function library()
    {
        return $this->belongsTo(Library::class);
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function book()
    {
        return $this->belongsTo(Book::class);
    }

    public function copies()
    {
        return $this->hasMany(OrderItemCopy::class);
    }
}
