<?php

namespace App\Models;

use App\Enums\BookCopyStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class BookCopy extends Model
{
    protected $fillable = [
        'book_id',
        'branch_id',
        'library_id',
        'barcode',
        'status',
        'acquired_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'acquired_at' => 'date',
            'status' => BookCopyStatus::class,
        ];
    }

    public function scopeAvailable(Builder $query): void
    {
        $query->where($query->qualifyColumn('status'), BookCopyStatus::Available)
            ->whereHas('branch', fn (Builder $branchQuery) => $branchQuery->active());
    }

    public function book()
    {
        return $this->belongsTo(Book::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function library()
    {
        return $this->belongsTo(Library::class);
    }

    public function orderItemCopies()
    {
        return $this->hasMany(OrderItemCopy::class);
    }
}
