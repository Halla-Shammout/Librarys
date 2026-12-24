<?php

namespace App\Actions\Catalog;

use App\Enums\BookCopyStatus;
use App\Models\Book;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DeleteBookAction
{
    public function execute(Book $book): void
    {
        DB::transaction(function () use ($book) {
            $book = Book::query()->whereKey($book->id)->lockForUpdate()->firstOrFail();

            $blocked = $book->copies()
                ->whereIn('status', [
                    BookCopyStatus::Borrowed,
                    BookCopyStatus::Reserved,
                ])
                ->lockForUpdate()
                ->exists();

            if ($blocked) {
                throw ValidationException::withMessages([
                    'book' => [__('messages.book_delete_blocked')],
                ]);
            }

            $book->delete();
        });
    }
}
