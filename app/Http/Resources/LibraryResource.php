<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LibraryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $translation = $this->translation();

        return [
            'id' => $this->id,
            'name' => $translation?->name,
            'description' => $translation?->description,
            'phone' => $this->phone,
            'email' => $this->email,
            'logo' => $this->logo,
            'is_active' => $this->is_active,
            'assigned_manager' => $this->when(
                $request->is('api/dashboard/*'),
                fn () => $this->whenLoaded(
                    'managers',
                    function () {
                        $manager = $this->managers->first();

                        return $manager ? UserResource::make($manager) : null;
                    }
                )
            ),
            'branches_count' => $this->active_branches_count ?? 0,
            'books_count' => $this->active_books_count ?? 0,
            'available_copies_count' => $this->available_copies_count ?? 0,
        ];
    }
}
