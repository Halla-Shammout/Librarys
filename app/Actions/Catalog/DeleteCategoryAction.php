<?php

namespace App\Actions\Catalog;

use App\Models\Category;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DeleteCategoryAction
{
    public function execute(Category $category): void
    {
        DB::transaction(function () use ($category) {
            $category = Category::query()->whereKey($category->id)->lockForUpdate()->firstOrFail();

            if ($category->books()->exists()) {
                throw ValidationException::withMessages([
                    'category' => [__('messages.category_delete_blocked')],
                ]);
            }

            $category->delete();
        });
    }
}
