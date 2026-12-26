<?php

namespace App\Actions\Catalog;

use App\Models\Author;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DeleteAuthorAction
{
    public function execute(Author $author): void
    {
        DB::transaction(function () use ($author) {
            $author = Author::query()->whereKey($author->id)->lockForUpdate()->firstOrFail();

            if ($author->books()->exists()) {
                throw ValidationException::withMessages([
                    'author' => [__('messages.author_delete_blocked')],
                ]);
            }

            $author->delete();
        });
    }
}
