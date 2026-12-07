<?php

namespace App\Services;

use App\Models\Album;
use App\Models\Artist;
use App\Models\Song;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Conversa com a API gratuita do Deezer (não precisa de chave).
 * Ela entrega previews de 30s em MP3, capas e dados de artista/álbum.
 */
class DeezerService
{
    /** Top músicas do momento */
    public function top(int $limite = 30): array
    {
        return $this->get('/chart/0/tracks', ['limit' => $limite])['data'] ?? [];
    }

    /** Busca por texto (música, artista...) */
    public function buscar(string $termo, int $limite = 25): array
    {
        return $this->get('/search', ['q' => $termo, 'limit' => $limite])['data'] ?? [];
    }

    /** Uma faixa pelo id (usada para RENOVAR o link do preview) */
    public function faixa(int $deezerId): ?array
    {
        $dados = $this->get("/track/{$deezerId}");

        return isset($dados['id']) ? $dados : null;
    }

    /**
     * Salva (ou atualiza) várias faixas do Deezer no nosso banco
     * e devolve as Songs com album.artist carregados.
     */
    public function importarVarias(array $faixas): Collection
    {
        $ids = DB::transaction(function () use ($faixas) {
            $ids = [];

            foreach ($faixas as $faixa) {
                $song = $this->importar($faixa);
                if ($song) {
                    $ids[] = $song->id;
                }
            }

            return $ids;
        });

        $ids = array_values(array_unique($ids)); // o Deezer às vezes repete faixas

        $songs = Song::with('album.artist')->whereIn('id', $ids)->get()->keyBy('id');

        // mantém a ordem original do Deezer
        return new Collection(collect($ids)->map(fn ($id) => $songs[$id])->all());
    }

    /** Cria Artist -> Album -> Song a partir de uma faixa do Deezer */
    public function importar(array $faixa): ?Song
    {
        // faixas sem preview não tocam: ignoramos
        if (empty($faixa['preview']) || empty($faixa['artist']['id']) || empty($faixa['album']['id'])) {
            return null;
        }

        $artista = Artist::firstOrCreate(
            ['deezer_id' => $faixa['artist']['id']],
            [
                'name'            => $faixa['artist']['name'],
                'genre'           => 'Variado',
                'profile_pic_url' => $faixa['artist']['picture_medium'] ?? '',
            ],
        );

        $album = Album::firstOrCreate(
            ['deezer_id' => $faixa['album']['id']],
            [
                'artist_id'    => $artista->id,
                'title'        => $faixa['album']['title'] ?? 'Single',
                'release_year' => null,
                'cover_image'  => $faixa['album']['cover_big'] ?? $faixa['album']['cover_medium'] ?? null,
            ],
        );

        return Song::updateOrCreate(
            ['deezer_id' => $faixa['id']],
            [
                'albuns_id'        => $album->id,
                'title'            => $faixa['title_short'] ?? $faixa['title'],
                'is_explict'       => (bool) ($faixa['explicit_lyrics'] ?? false),
                'duration_seconds' => max(1, (int) ($faixa['duration'] ?? 30)),
                'track_number'     => 1,
                'audio_path'       => $faixa['preview'], // sempre atualiza o link
            ],
        );
    }

    /**
     * Devolve uma URL de áudio que FUNCIONA agora.
     * Os links do Deezer expiram; quando isso acontece pedimos um novo.
     */
    public function urlAtualizada(Song $song): ?string
    {
        $url = $song->audio_path;

        if ($song->deezer_id && (! $url || $this->expirou($url))) {
            try {
                $faixa = $this->faixa($song->deezer_id);
            } catch (RuntimeException) {
                $faixa = null;
            }

            if (! empty($faixa['preview'])) {
                $song->update(['audio_path' => $faixa['preview']]);
                $url = $faixa['preview'];
            }
        }

        if (! $url) {
            return null;
        }

        // arquivo enviado por upload fica em storage/app/public
        return str_starts_with($url, 'http') ? $url : asset('storage/' . $url);
    }

    private function expirou(string $url): bool
    {
        // o link vem assim: ...?hdnea=exp=1733500000~acl=...
        if (preg_match('/exp=(\d+)/', $url, $m)) {
            return (int) $m[1] < time() + 300; // vence em menos de 5 min
        }

        return false;
    }

    private function get(string $caminho, array $query = []): array
    {
        try {
            $resposta = Http::baseUrl(config('services.deezer.url'))
                ->acceptJson()
                ->timeout(8)
                ->retry(2, 200, throw: false)
                ->withOptions(['verify' => filter_var(config('services.deezer.verify_ssl'), FILTER_VALIDATE_BOOLEAN)])
                ->get($caminho, $query);
        } catch (ConnectionException $e) {
            throw new RuntimeException('Não foi possível falar com o Deezer: ' . $e->getMessage(), 0, $e);
        }

        if ($resposta->failed()) {
            throw new RuntimeException('O Deezer respondeu com erro ' . $resposta->status());
        }

        $json = $resposta->json() ?? [];

        // o Deezer devolve erros com status 200 e {"error": {...}}
        if (isset($json['error'])) {
            throw new RuntimeException('Deezer: ' . ($json['error']['message'] ?? 'erro desconhecido'));
        }

        return $json;
    }
}