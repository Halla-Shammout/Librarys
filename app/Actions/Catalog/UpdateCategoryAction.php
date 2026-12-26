<?php

namespace App\Actions\Catalog;

use App\Models\Category;
use Illuminate\Support\Facades\DB;

class UpdateCategoryAction
{
    /**
     * @param  array{is_active?: bool|null, translations: list<array{locale: string, name: string}>}  $data
     */
    public function execute(Category $category, array $data): Category
    {
        return DB::transaction(function () use ($category, $data) {
            $category = Category::query()->whereKey($category->id)->lockForUpdate()->firstOrFail();

            $category->update([
                'is_active' => $data['is_active'] ?? $category->is_active,
            ]);

            foreach ($data['translations'] as $translation) {
                $category->translations()->updateOrCreate(
                    ['locale' => $translation['locale']],
                    ['name' => $translation['name']]
                );
            }

            return $category->fresh(['translations']);
        });
    }
}
