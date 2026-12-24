<?php

namespace App\Actions\Catalog;

use App\Enums\BookCopyStatus;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Branch;
use Illuminate\Support\Str;

class AddBookCopiesAction
{
    public function execute(Book $book, Branch $branch, int $count, ?string $acquiredAt = null): int
    {
        $now = now();

        BookCopy::insert(array_map(fn () => [
            'book_id' => $book->id,
            'branch_id' => $branch->id,
            'library_id' => $branch->library_id,
            'barcode' => 'BC-'.Str::uuid(),
            'status' => BookCopyStatus::Available->value,
            'acquired_at' => $acquiredAt,
            'created_at' => $now,
            'updated_at' => $now,
        ], range(1, $count)));

        return $count;
    }
}
