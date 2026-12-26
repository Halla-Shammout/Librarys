<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BranchInventoryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $translation = $this->translation();

        return [
            'id' => $this->id,
            'library_id' => $this->library_id,
            'title' => $translation?->title,
            'description' => $translation?->description,
            'isbn' => $this->isbn,
            'price' => $this->price,
            'cover_image' => $this->cover_image,
            'is_active' => $this->is_active,
            'authors' => AuthorResource::collection($this->whenLoaded('authors')),
            'categories' => CategoryResource::collection($this->whenLoaded('categories')),
            'total_copies' => (int) ($this->total_copies ?? 0),
            'available_copies' => (int) ($this->available_copies ?? 0),
        ];
    }
}
