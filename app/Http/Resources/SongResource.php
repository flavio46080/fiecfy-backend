<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SongResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'               => $this->id,
            'title'            => $this->title,
            'explicit'         => (bool) $this->is_explict,
            'duration'         => $this->duracao,            // "03:35" (Accessor)
            'duration_seconds' => $this->duration_seconds,
            'track_number'     => $this->track_number,

            // O front toca ESTA url. Ela passa pelo nosso back-end, que renova
            // o link do Deezer quando ele expira (veja MusicaController@audio).
            'audio_url'        => $this->audio_path ? url("/api/musicas/{$this->id}/audio") : null,

            // atalhos para o front não precisar navegar em album.artist
            'artist_name'      => $this->whenLoaded('album', fn() => $this->album->artist?->name),
            'cover_url'        => $this->whenLoaded('album', fn() => $this->album->cover_url),

            'album'            => new AlbumResource($this->whenLoaded('album')),
        ];
    }
}
