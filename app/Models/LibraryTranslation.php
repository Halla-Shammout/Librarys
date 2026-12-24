<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LibraryTranslation extends Model
{
    protected $fillable = [
        'library_id',
        'locale',
        'name',
        'description',
    ];

    public function library()
    {
        return $this->belongsTo(Library::class);
    }
}
