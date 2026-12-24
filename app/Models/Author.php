<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;

class Author extends Model
{
    use HasTranslations;

    protected $fillable = [
        'library_id',
        'photo',
    ];

    public function library()
    {
        return $this->belongsTo(Library::class);
    }

    public function translations()
    {
        return $this->hasMany(AuthorTranslation::class);
    }

    public function books()
    {
        return $this->belongsToMany(
            Book::class,
            'book_authors'
        )->withPivot('library_id')->withTimestamps();
    }
}
