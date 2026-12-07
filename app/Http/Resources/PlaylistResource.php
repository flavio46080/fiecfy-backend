<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PlaylistResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'          => $this->id,
            'name'        => $this->name,
            'genre'       => $this->genre,
            'description' => $this->description,
            'created_at'  => $this->created_at,
            'songs_count' => $this->whenCounted('songs'),
            'songs'       => SongResource::collection($this->whenLoaded('songs')),
        ];
    }
}