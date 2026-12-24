<?php

namespace App\Http\Requests\Dashboard;

use App\Http\Middleware\SetLocale;
use App\Http\Requests\Concerns\InteractsWithManagedBranch;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBookRequest extends FormRequest
{
    use InteractsWithManagedBranch;

    public function rules(): array
    {
        $libraryId = $this->managedBranch()->library_id;

        return [
            'isbn' => ['nullable', 'string', 'max:20'],
            'price' => ['required', 'numeric', 'min:0'],
            'cover_image' => ['nullable', 'string', 'max:255'],
            'copies_count' => ['required', 'integer', 'min:1', 'max:500'],
            'acquired_at' => ['nullable', 'date'],

            'translations' => ['required', 'array', 'min:1'],
            'translations.*.locale' => ['required', 'string', Rule::in(SetLocale::SUPPORTED), 'distinct'],
            'translations.*.title' => ['required', 'string', 'max:255'],
            'translations.*.description' => ['nullable', 'string'],

            'author_ids' => ['present', 'array'],
            'author_ids.*' => [
                'integer',
                'distinct',
                Rule::exists('authors', 'id')->where('library_id', $libraryId),
            ],

            'category_ids' => ['present', 'array'],
            'category_ids.*' => [
                'integer',
                'distinct',
                Rule::exists('categories', 'id')
                    ->where('library_id', $libraryId)
                    ->where('is_active', true),
            ],
        ];
    }
}
