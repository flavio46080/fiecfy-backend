<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Song extends Model
{
    use HasFactory;

    protected $fillable = ['deezer_id', 'albuns_id', 'title', 'is_explict', 'duration_seconds', 'track_number', 'audio_path'];

    // acessor roda ao ler 
    protected function duracao(): Attribute
    {
        return Attribute::make(
            get: fn() => sprintf('%02d:%02d', intdiv($this->duration_seconds, 60), $this->duration_seconds % 60),
        );
    }

    public function album()
    {
        return $this->belongsTo(Album::class, 'albuns_id');
    }

    public function playlists()
    {
        return $this->belongsToMany(Playlist::class);
    }

    public function likedBy()
    {
        return $this->belongsToMany(User::class, 'song_user')->withTimestamps();
    }
}
