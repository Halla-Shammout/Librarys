<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BookResource extends JsonResource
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
            'authors' => AuthorResource::collection($this->whenLoaded('authors')),
            'categories' => CategoryResource::collection($this->whenLoaded('categories')),
            'available_copies_count' => $this->available_copies_count ?? 0,
        ];
    }
}
