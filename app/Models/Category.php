<?php

namespace App\Models;

use App\Models\Concerns\HasActiveScope;
use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    use HasActiveScope, HasTranslations;

    protected $fillable = [
        'library_id',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function library()
    {
        return $this->belongsTo(Library::class);
    }

    public function translations()
    {
        return $this->hasMany(CategoryTranslation::class);
    }

    public function books()
    {
        return $this->belongsToMany(
            Book::class,
            'book_categories'
        )->withPivot('library_id')->withTimestamps();
    }
}
