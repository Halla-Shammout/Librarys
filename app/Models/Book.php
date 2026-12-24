<?php

namespace App\Models;

use App\Models\Concerns\HasActiveScope;
use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;

class Book extends Model
{
    use HasActiveScope, HasTranslations;

    protected $fillable = [
        'library_id',
        'isbn',
        'price',
        'cover_image',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function library()
    {
        return $this->belongsTo(Library::class);
    }

    public function translations()
    {
        return $this->hasMany(BookTranslation::class);
    }

    public function categories()
    {
        return $this->belongsToMany(
            Category::class,
            'book_categories'
        )->withPivot('library_id')->withTimestamps();
    }

    public function authors()
    {
        return $this->belongsToMany(
            Author::class,
            'book_authors'
        )->withPivot('library_id')->withTimestamps();
    }

    public function copies()
    {
        return $this->hasMany(BookCopy::class);
    }

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }
}
