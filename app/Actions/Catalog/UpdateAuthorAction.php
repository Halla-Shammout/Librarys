<?php

namespace App\Actions\Catalog;

use App\Models\Author;
use Illuminate\Support\Facades\DB;

class UpdateAuthorAction
{
    /**
     * @param  array{photo?: string|null, translations: list<array{locale: string, name: string, bio?: string|null}>}  $data
     */
    public function execute(Author $author, array $data): Author
    {
        return DB::transaction(function () use ($author, $data) {
            $author = Author::query()->whereKey($author->id)->lockForUpdate()->firstOrFail();

            $author->update([
                'photo' => array_key_exists('photo', $data) ? $data['photo'] : $author->photo,
            ]);

            foreach ($data['translations'] as $translation) {
                $author->translations()->updateOrCreate(
                    ['locale' => $translation['locale']],
                    [
                        'name' => $translation['name'],
                        'bio' => $translation['bio'] ?? null,
                    ]
                );
            }

            return $author->fresh(['translations']);
        });
    }
}
