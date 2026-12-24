<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'status' => $this->status,
            'payment_status' => $this->payment_status,
            'rejection_reason' => $this->rejection_reason,
            'notes' => $this->notes,
            'borrower' => $this->whenLoaded('borrower', fn () => [
                'id' => $this->borrower->id,
                'first_name' => $this->borrower->first_name,
                'last_name' => $this->borrower->last_name,
                'phone' => $this->borrower->phone,
            ]),
            'items' => $this->whenLoaded('items', fn () => $this->items->map(fn ($item) => [
                'id' => $item->id,
                'book_id' => $item->book_id,
                'title' => $item->book?->translation()?->title,
                'quantity' => $item->quantity,
                'borrow_days' => $item->borrow_days,
                'copies' => $item->relationLoaded('copies')
                    ? $item->copies->map(fn ($copy) => [
                        'id' => $copy->id,
                        'book_copy_id' => $copy->book_copy_id,
                        'status' => $copy->status,
                        'due_at' => $copy->due_at,
                        'late_fee_amount' => $copy->late_fee_amount,
                        'late_fee_status' => $copy->late_fee_status,
                        'deposit_status' => $copy->deposit_status,
                    ])->values()
                    : [],
            ])->values()),
            'created_at' => $this->created_at,
        ];
    }
}
