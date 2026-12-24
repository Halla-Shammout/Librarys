<?php

namespace App\Http\Requests\Dashboard;

use App\Http\Middleware\SetLocale;
use App\Http\Requests\Concerns\InteractsWithManagedBranch;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCategoryRequest extends FormRequest
{
    use InteractsWithManagedBranch;

    public function rules(): array
    {
        return [
            'translations' => ['required', 'array', 'min:1'],
            'translations.*.locale' => ['required', 'string', Rule::in(SetLocale::SUPPORTED), 'distinct'],
            'translations.*.name' => ['required', 'string', 'max:255'],
        ];
    }
}
