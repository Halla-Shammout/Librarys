<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BookTranslation extends Model
{
    protected $fillable = [
        'book_id',
        'locale',
        'title',
        'description',
    ];

    public function book()
    {
        return $this->belongsTo(Book::class);
    }
}
