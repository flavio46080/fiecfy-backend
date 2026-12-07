<?php

use App\Http\Controllers\AlbumController;
use App\Http\Controllers\ArtistaController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CatalogoController;
use App\Http\Controllers\CurtidaController;
use App\Http\Controllers\MusicaController;
use App\Http\Controllers\PlaylistController;
use App\Http\Resources\UserResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// ---------- PÚBLICAS ----------
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::apiResource('artistas', ArtistaController::class)->only(['index', 'show']);
Route::apiResource('albuns', AlbumController::class)->only(['index', 'show']);
Route::apiResource('musicas', MusicaController::class)->only(['index', 'show']);

// O <audio> do navegador não consegue enviar token, então esta rota é pública.
Route::get('/musicas/{id}/audio', [MusicaController::class, 'audio']);

// ---------- PROTEGIDAS (precisam do Bearer Token) ----------

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', fn (Request $request) => new UserResource($request->user()));
    Route::post('/logout', [AuthController::class, 'logout']);

    // Catálogo vindo do Deezer
    Route::get('/catalogo/top', [CatalogoController::class, 'top']);
    Route::get('/catalogo/busca', [CatalogoController::class, 'busca']);

    // Playlists do próprio usuário
    Route::apiResource('playlists', PlaylistController::class);
    Route::post('/playlists/{id}/songs', [PlaylistController::class, 'addSong']);
    Route::delete('/playlists/{id}/songs/{songId}', [PlaylistController::class, 'removeSong']);

    // Músicas curtidas
    Route::get('/curtidas', [CurtidaController::class, 'index']);
    Route::post('/curtidas/{songId}', [CurtidaController::class, 'store']);
    Route::delete('/curtidas/{songId}', [CurtidaController::class, 'destroy']);

    // CRUD do catálogo (cadastro manual)
    Route::apiResource('artistas', ArtistaController::class)->except(['index', 'show']);
    Route::apiResource('albuns', AlbumController::class)->except(['index', 'show']);
    Route::apiResource('musicas', MusicaController::class)->except(['index', 'show']);
});