<?php

namespace App\Actions\Catalog;

use App\Models\Author;
use App\Models\Branch;
use Illuminate\Support\Facades\DB;

class CreateAuthorAction
{
    public function execute(Branch $branch, array $data): Author
    {
        return DB::transaction(function () use ($branch, $data) {
            $author = Author::create([
                'library_id' => $branch->library_id,
                'photo' => $data['photo'] ?? null,
            ]);

            $author->translations()->createMany($data['translations']);

            return $author;
        });
    }
}
