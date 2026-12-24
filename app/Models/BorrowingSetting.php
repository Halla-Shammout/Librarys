<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BorrowingSetting extends Model
{
    protected $fillable = [
        'branch_id',
        'borrowing_fee_per_book',
        'late_fee_per_day',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'borrowing_fee_per_book' => 'decimal:2',
            'late_fee_per_day' => 'decimal:2',
        ];
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function updatedBy()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
