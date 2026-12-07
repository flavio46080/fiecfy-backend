<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // "genres" estava presa a UMA música e nunca teve Model: removida
        Schema::dropIfExists('genres');

        // Identificador do item na API do Deezer (evita duplicar ao importar)
        Schema::table('artists', function (Blueprint $table) {
            $table->unsignedBigInteger('deezer_id')->nullable()->unique()->after('id');
        });

        Schema::table('albuns', function (Blueprint $table) {
            $table->unsignedBigInteger('deezer_id')->nullable()->unique()->after('id');
        });

        Schema::table('songs', function (Blueprint $table) {
            $table->unsignedBigInteger('deezer_id')->nullable()->unique()->after('id');
        });

        // Ajustes que quebravam a importação
        Schema::table('albuns', function (Blueprint $table) {
            $table->integer('release_year')->nullable()->change();
        });

        Schema::table('songs', function (Blueprint $table) {
            $table->text('audio_path')->nullable()->change(); // URL do Deezer passa de 255
        });

        // Playlists passam a ter DONO
        Schema::table('playlists', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('id')->constrained()->cascadeOnDelete();
            $table->text('description')->nullable()->after('genre');
        });

        Schema::table('playlists', function (Blueprint $table) {
            $table->string('genre')->nullable()->change();
        });

        // Não repetir a mesma música na mesma playlist
        Schema::table('playlist_song', function (Blueprint $table) {
            $table->unique(['playlist_id', 'song_id']);
        });

        // Músicas curtidas por usuário
        Schema::create('song_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('song_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['user_id', 'song_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('song_user');

        Schema::table('playlist_song', function (Blueprint $table) {
            $table->dropUnique(['playlist_id', 'song_id']);
        });

        Schema::table('playlists', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
            $table->dropColumn('description');
        });

        Schema::table('songs', function (Blueprint $table) {
            $table->dropUnique(['deezer_id']);
            $table->dropColumn('deezer_id');
        });

        Schema::table('albuns', function (Blueprint $table) {
            $table->dropUnique(['deezer_id']);
            $table->dropColumn('deezer_id');
        });

        Schema::table('artists', function (Blueprint $table) {
            $table->dropUnique(['deezer_id']);
            $table->dropColumn('deezer_id');
        });
    }
};