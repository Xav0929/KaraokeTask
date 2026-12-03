<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 60)->unique();
            $table->string('slug', 70)->unique();
            $table->timestamps();
        });

        Schema::create('songs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title', 120);
            $table->string('artist', 120);
            $table->string('language', 40)->default('English');
            $table->unsignedInteger('duration_seconds')->nullable();
            $table->string('media_provider', 24)->nullable();
            $table->string('media_reference', 2048)->nullable();
            $table->string('license_name', 160)->nullable();
            $table->string('license_url', 2048)->nullable();
            $table->string('lyrics_source_url', 2048)->nullable();
            $table->timestamp('rights_verified_at')->nullable();
            $table->boolean('is_published')->default(false);
            $table->timestamps();
            $table->index(['is_published', 'title']);
            $table->index(['category_id', 'language']);
        });

        Schema::create('lyric_cues', function (Blueprint $table) {
            $table->id();
            $table->foreignId('song_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('time_ms');
            $table->string('text', 500);
            $table->unsignedSmallInteger('position');
            $table->timestamps();
            $table->unique(['song_id', 'position']);
            $table->index(['song_id', 'time_ms']);
        });

        Schema::create('playlists', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 80);
            $table->timestamps();
            $table->unique(['user_id', 'name']);
        });

        Schema::create('playlist_song', function (Blueprint $table) {
            $table->foreignId('playlist_id')->constrained()->cascadeOnDelete();
            $table->foreignId('song_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();
            $table->primary(['playlist_id', 'song_id']);
        });

        Schema::create('favorites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('song_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['user_id', 'song_id']);
        });

        Schema::create('queue_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('song_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('position');
            $table->timestamps();
            $table->unique(['user_id', 'position']);
            $table->index(['user_id', 'position']);
        });

        Schema::create('listening_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('song_id')->constrained()->cascadeOnDelete();
            $table->timestamp('played_at');
            $table->timestamps();
            $table->index(['user_id', 'played_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('listening_activities');
        Schema::dropIfExists('queue_items');
        Schema::dropIfExists('favorites');
        Schema::dropIfExists('playlist_song');
        Schema::dropIfExists('playlists');
        Schema::dropIfExists('lyric_cues');
        Schema::dropIfExists('songs');
        Schema::dropIfExists('categories');
    }
};
