<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AuthorResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $translation = $this->translation();

        return [
            'id' => $this->id,
            'name' => $translation?->name,
            'bio' => $this->when($request->is('api/dashboard/*'), $translation?->bio),
            'photo' => $this->when($request->is('api/dashboard/*'), $this->photo),
        ];
    }
}
