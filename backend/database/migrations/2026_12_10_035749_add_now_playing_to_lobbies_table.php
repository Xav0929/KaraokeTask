<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
      public function up(): void
    {
        Schema::table('lobbies', function (Blueprint $table) {
            $table->foreignId('now_playing_song_id')->nullable()->after('code')->constrained('songs')->nullOnDelete();
            $table->timestamp('now_playing_at')->nullable()->after('now_playing_song_id');
        });
    }

    public function down(): void
    {
        Schema::table('lobbies', function (Blueprint $table) {
            $table->dropConstrainedForeignId('now_playing_song_id');
            $table->dropColumn('now_playing_at');
        });
    }
};