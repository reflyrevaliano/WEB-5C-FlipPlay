<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MediaResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'type' => $this->type,
            'genre' => $this->genre,
            'aura' => $this->aura,
            'release_year' => $this->release_year,
            'episodes_or_chapters' => $this->episodes_or_chapters,
            'rating' => $this->rating,
            'synopsis' => $this->synopsis,
            'cover_path' => $this->cover_path,
            'cover_url' => $this->cover_url,
            'creator' => new UserResource($this->whenLoaded('creator')),
            'collectors' => UserResource::collection($this->whenLoaded('collectors')),
            'collectors_count' => $this->whenCounted('collectors'),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
