<?php

namespace App\Http\Controllers;

use App\Http\Requests\AddSongRequest;
use App\Http\Requests\PlaylistRequest;
use App\Http\Resources\PlaylistResource;
use Illuminate\Http\Request;

/**
 * Todas as ações trabalham SOMENTE nas playlists do usuário logado:
 * $request->user()->playlists() já filtra por user_id.
 * Se tentar mexer na playlist de outra pessoa => 404.
 */
class PlaylistController extends Controller
{
    public function index(Request $request)
    {
        $playlists = $request->user()->playlists()
            ->withCount('songs')
            ->when($request->search, fn ($q, $busca) => $q->where('name', 'like', "%{$busca}%"))
            ->latest()
            ->paginate(30);

        return PlaylistResource::collection($playlists);
    }

    public function show(Request $request, $id)
    {
        $playlist = $request->user()->playlists()
            ->with(['songs' => fn ($q) => $q->with('album.artist')->orderByPivot('created_at')])
            ->withCount('songs')
            ->findOrFail($id);

        return new PlaylistResource($playlist);
    }

    public function store(PlaylistRequest $request)
    {
        $playlist = $request->user()->playlists()->create($request->validated());

        return (new PlaylistResource($playlist->loadCount('songs')))->response()->setStatusCode(201);
    }

    public function update(PlaylistRequest $request, $id)
    {
        $playlist = $request->user()->playlists()->findOrFail($id);
        $playlist->update($request->validated());

        return new PlaylistResource($playlist->loadCount('songs'));
    }

    public function destroy(Request $request, $id)
    {
        $request->user()->playlists()->findOrFail($id)->delete(); // SoftDelete: vai para a "lixeira"

        return response()->json(['mensagem' => 'Playlist removida com sucesso.']);
    }

    public function addSong(AddSongRequest $request, $id)
    {
        $playlist = $request->user()->playlists()->findOrFail($id);
        $playlist->songs()->syncWithoutDetaching([$request->song_id]); // não duplica

        return new PlaylistResource(
            $playlist->load(['songs' => fn ($q) => $q->with('album.artist')->orderByPivot('created_at')])
                ->loadCount('songs')
        );
    }

    public function removeSong(Request $request, $id, $songId)
    {
        $playlist = $request->user()->playlists()->findOrFail($id);
        $playlist->songs()->detach($songId);

        return response()->json(['mensagem' => 'Música removida da playlist.']);
    }
}