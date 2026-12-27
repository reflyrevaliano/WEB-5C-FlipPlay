<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $isPrivateContext = $request->is('api/auth/*')
            || auth('api')->id() === $this->id;

        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->when($isPrivateContext, $this->email),
            'role' => $this->when($isPrivateContext || $this->role === 'creator', $this->role),
            'collections' => MediaResource::collection($this->whenLoaded('collections')),
            'created_at' => $this->when($isPrivateContext, fn () => $this->created_at?->toISOString()),
        ];
    }
}
