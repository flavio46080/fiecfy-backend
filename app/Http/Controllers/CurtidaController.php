<?php

namespace App\Http\Controllers;

use App\Http\Resources\SongResource;
use App\Models\Song;
use Illuminate\Http\Request;

/** "Músicas curtidas" do usuário logado (biblioteca) */
class CurtidaController extends Controller
{
    public function index(Request $request)
    {
        $musicas = $request->user()->likedSongs()
            ->with('album.artist')
            ->orderByPivot('created_at', 'desc')
            ->get();

        return SongResource::collection($musicas);
    }

    public function store(Request $request, $songId)
    {
        Song::findOrFail($songId);
        $request->user()->likedSongs()->syncWithoutDetaching([$songId]);

        return response()->json(['mensagem' => 'Música curtida.'], 201);
    }

    public function destroy(Request $request, $songId)
    {
        $request->user()->likedSongs()->detach($songId);

        return response()->json(['mensagem' => 'Música removida das curtidas.']);
    }
}