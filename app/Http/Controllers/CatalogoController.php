<?php

namespace App\Http\Controllers;

use App\Http\Resources\SongResource;
use App\Services\DeezerService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use RuntimeException;

/**
 * Catálogo de músicas vindo do Deezer (API gratuita).
 * Cada faixa é salva no nosso banco; assim ela ganha um id nosso
 * e pode ser colocada em playlists e curtida.
 */
class CatalogoController extends Controller
{
    public function top(DeezerService $deezer)
    {
        try {
            // cache de 10 min: evita chamar o Deezer a cada abertura da Home
            $faixas = Cache::remember('deezer.top', 600, fn () => $deezer->top(30));

            return SongResource::collection($deezer->importarVarias($faixas));
        } catch (RuntimeException $e) {
            report($e);

            return response()->json(['message' => 'O serviço de músicas está indisponível agora. Tente de novo.'], 502);
        }
    }

    public function busca(Request $request, DeezerService $deezer)
    {
        $request->validate(
            ['q' => ['required', 'string', 'min:2', 'max:100']],
            ['q.required' => 'Digite algo para buscar.', 'q.min' => 'Digite pelo menos 2 letras.'],
        );

        try {
            $faixas = $deezer->buscar($request->q, 25);

            return SongResource::collection($deezer->importarVarias($faixas));
        } catch (RuntimeException $e) {
            report($e);

            return response()->json(['message' => 'O serviço de músicas está indisponível agora. Tente de novo.'], 502);
        }
    }
}