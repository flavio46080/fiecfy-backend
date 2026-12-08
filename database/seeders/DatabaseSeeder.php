<?php

namespace Database\Seeders;

use App\Models\Album;
use App\Models\Artist;
use App\Models\Playlist;
use App\Models\Song;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        if (User::where('email', 'teste@fiecfy.com')->exists()) {
            return;
        }

        // Usuário de teste: senha padrão do UserFactory = "password"
        $usuarioTeste = User::factory()->create([
            'name'  => 'Flávio',
            'email' => 'teste@fiecfy.com',
        ]);

        // 10 artistas, cada um com 2-3 álbuns, cada álbum com 6-10 músicas
        Artist::factory(10)->create()->each(function ($artist) {
            Album::factory(rand(2, 3))->for($artist)->create()->each(function ($album) {
                Song::factory(rand(6, 10))->for($album)->create();
            });
        });

        // 5 playlists, cada uma com 8 músicas sorteadas (tabela pivô)
        $idsMusicas = Song::pluck('id');

        Playlist::factory(5)->for($usuarioTeste)->create()->each(function ($playlist) use ($idsMusicas) {
            $playlist->songs()->attach($idsMusicas->random(8)->all());
        });
    }
}
