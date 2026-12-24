<?php

namespace App\Actions\Catalog;

use App\Models\Branch;
use App\Models\Category;
use Illuminate\Support\Facades\DB;

class CreateCategoryAction
{
    public function execute(Branch $branch, array $translations): Category
    {
        return DB::transaction(function () use ($branch, $translations) {
            $category = Category::create([
                'library_id' => $branch->library_id,
                'is_active' => true,
            ]);

            $category->translations()->createMany($translations);

            return $category;
        });
    }
}
