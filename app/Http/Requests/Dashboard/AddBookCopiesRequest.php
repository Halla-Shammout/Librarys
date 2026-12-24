<?php

namespace App\Http\Requests\Dashboard;

use App\Http\Requests\Concerns\InteractsWithManagedBranch;
use Illuminate\Foundation\Http\FormRequest;

class AddBookCopiesRequest extends FormRequest
{
    use InteractsWithManagedBranch;

    public function rules(): array
    {
        return [
            'copies_count' => ['required', 'integer', 'min:1', 'max:500'],
            'acquired_at' => ['nullable', 'date'],
        ];
    }
}
