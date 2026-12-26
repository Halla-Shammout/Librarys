<?php

namespace App\Http\Requests\Dashboard;

use App\Http\Requests\ListingRequest;
use Illuminate\Validation\Rule;

class ListInventoryRequest extends ListingRequest
{
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'category_id' => [
                'nullable',
                'integer',
                Rule::exists('categories', 'id'),
            ],
        ];
    }
}
