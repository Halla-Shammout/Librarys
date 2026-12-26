<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BranchResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $translation = $this->translation();

        return [
            'id' => $this->id,
            'library_id' => $this->when($this->relationLoaded('library'), $this->library_id),
            'library_name' => $this->whenLoaded('library', fn () => $this->library->translation()?->name),
            'name' => $translation?->name,
            'address' => $translation?->address,
            'phone' => $this->phone,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'is_active' => $this->is_active,
            'assigned_manager' => $this->when(
                $request->is('api/dashboard/*'),
                fn () => $this->whenLoaded(
                    'manager',
                    fn () => $this->manager ? UserResource::make($this->manager) : null
                )
            ),
            'available_copies_count' => $this->available_copies_count ?? 0,
            'distance_km' => $this->when(isset($this->distance_km), fn () => round((float) $this->distance_km, 3)),
        ];
    }
}
