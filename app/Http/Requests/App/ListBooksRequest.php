<?php

namespace App\Http\Requests\App;

use App\Http\Requests\ListingRequest;
use Illuminate\Validation\Rule;

class ListBooksRequest extends ListingRequest
{
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'category_id' => [
                'nullable',
                'integer',
                Rule::exists('categories', 'id')
                    ->where('library_id', (int) $this->route('library'))
                    ->where('is_active', true),
            ],
        ];
    }
}
