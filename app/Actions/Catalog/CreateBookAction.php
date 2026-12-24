<?php

namespace App\Actions\Catalog;

use App\Models\Book;
use App\Models\Branch;
use App\Models\Library;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreateBookAction
{
    public function __construct(
        private AddBookCopiesAction $addBookCopies
    ) {}

    public function execute(Branch $branch, array $data): Book
    {
        return DB::transaction(function () use ($branch, $data) {
            // Serializes book creation per library so the duplicate check below
            // cannot be raced by a concurrent request.
            Library::whereKey($branch->library_id)->lockForUpdate()->first();

            if ($this->isDuplicate($branch->library_id, $data)) {
                throw ValidationException::withMessages([
                    'book' => [__('messages.book_duplicate')],
                ]);
            }

            $book = Book::create([
                'library_id' => $branch->library_id,
                'isbn' => $data['isbn'] ?? null,
                'price' => $data['price'],
                'cover_image' => $data['cover_image'] ?? null,
                'is_active' => true,
            ]);

            $book->translations()->createMany($data['translations']);

            $pivot = ['library_id' => $branch->library_id];
            $book->authors()->attach(array_fill_keys($data['author_ids'], $pivot));
            $book->categories()->attach(array_fill_keys($data['category_ids'], $pivot));

            $this->addBookCopies->execute(
                $book,
                $branch,
                $data['copies_count'],
                $data['acquired_at'] ?? null
            );

            return $book;
        });
    }

    private function isDuplicate(int $libraryId, array $data): bool
    {
        $query = Book::query()->where('library_id', $libraryId);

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
