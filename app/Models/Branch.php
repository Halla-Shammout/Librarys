<?php

namespace App\Models;

use App\Models\Concerns\HasActiveScope;
use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;

class Branch extends Model
{
    use HasActiveScope, HasTranslations;

    protected $fillable = [
        'library_id',
        'manager_id',
        'phone',
        'latitude',
        'longitude',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'is_active' => 'boolean',
        ];
    }

    public function library()
    {
        return $this->belongsTo(Library::class);
    }

    public function manager()
    {
        return $this->belongsTo(User::class, 'manager_id');
    }

    public function translations()
    {
        return $this->hasMany(BranchTranslation::class);
    }

    public function borrowingSetting()
    {
        return $this->hasOne(BorrowingSetting::class);
    }

    public function bookCopies()
    {
        return $this->hasMany(BookCopy::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }
}
