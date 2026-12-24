<?php

namespace App\Http\Requests\Dashboard;

use Illuminate\Foundation\Http\FormRequest;

class PrepareOrderRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1'],
            'items.*.order_item_id' => ['required', 'integer', 'distinct'],
            'items.*.copy_ids' => ['required', 'array', 'min:1'],
            'items.*.copy_ids.*' => ['required', 'integer', 'distinct'],
        ];
    }
}
