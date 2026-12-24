<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LibraryManager extends Model
{
    public function library()
    {
        return $this->belongsTo(Library::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
