<?php

namespace App\Actions\Catalog;

use App\Models\Book;
use App\Models\Branch;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UpdateBookAction
{
    public function execute(Book $book, Branch $branch, array $data): Book
    {
        return DB::transaction(function () use ($book, $branch, $data) {
            $book = Book::query()->whereKey($book->id)->lockForUpdate()->firstOrFail();

            if ($this->isDuplicate($book, $branch->library_id, $data)) {
                throw ValidationException::withMessages([
                    'book' => [__('messages.book_duplicate_update')],
                ]);
            }

            $book->update([
                'isbn' => $data['isbn'] ?? null,
                'price' => $data['price'],
                'cover_image' => $data['cover_image'] ?? null,
                'is_active' => $data['is_active'] ?? $book->is_active,
            ]);

            foreach ($data['translations'] as $translation) {
                $book->translations()->updateOrCreate(
                    ['locale' => $translation['locale']],
                    [
                        'title' => $translation['title'],
                        'description' => $translation['description'] ?? null,
                    ]
                );
            }

            $pivot = ['library_id' => $branch->library_id];
            $book->authors()->sync(array_fill_keys($data['author_ids'], $pivot));
            $book->categories()->sync(array_fill_keys($data['category_ids'], $pivot));

            return $book->fresh(['translations', 'authors.translations', 'categories.translations']);
        });
    }

    private function isDuplicate(Book $book, int $libraryId, array $data): bool
    {
        $query = Book::query()
            ->where('library_id', $libraryId)
            ->whereKeyNot($book->id);

        if (! empty($data['isbn'])) {
            return $query->where('isbn', $data['isbn'])->exists();
        }

        $translation = $data['translations'][0];

        return $query->whereHas('translations', fn ($q) => $q
            ->where('locale', $translation['locale'])
            ->where('title', $translation['title'])
        )->exists();
    }
}
