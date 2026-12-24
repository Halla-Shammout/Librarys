<?php

namespace App\Http\Requests\App;

use App\Http\Middleware\SetLocale;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class NearestBranchRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'locale' => ['nullable', Rule::in(SetLocale::SUPPORTED)],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
        ];
    }
}
