<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Album extends Model
{
    use HasFactory;

    protected $table = 'albuns';

    protected $fillable = ['deezer_id', 'artist_id', 'title', 'release_year', 'cover_image'];

    // MUTATOR: roda ao SALVAR
    protected function title(): Attribute
    {
        return Attribute::make(
            set: fn (string $value) => mb_strtoupper($value),
        );
    }

    protected function coverUrl(): Attribute
{
    return Attribute::make(
        get: fn () => $this->cover_image
            ? (str_starts_with($this->cover_image, 'http') ? $this->cover_image : asset('storage/' . $this->cover_image))
            : null,
    );
}

    public function artist()
    {
        return $this->belongsTo(Artist::class);
    }

    public function songs()
    {
        return $this->hasMany(Song::class, 'albuns_id');
    }
}