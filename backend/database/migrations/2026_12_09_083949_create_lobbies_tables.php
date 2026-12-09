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
        Schema::create('lobbies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('host_id')->constrained('users')->cascadeOnDelete();
            $table->string('name', 80);
            $table->timestamps();
        });

        Schema::create('lobby_members', function (Blueprint $table) {
            $table->foreignId('lobby_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->primary(['lobby_id', 'user_id']);
        });

        Schema::create('lobby_queue_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lobby_id')->constrained()->cascadeOnDelete();
            $table->foreignId('song_id')->constrained()->cascadeOnDelete();
            $table->foreignId('added_by')->constrained('users')->cascadeOnDelete();
            $table->unsignedSmallInteger('position');
            $table->timestamps();
            $table->unique(['lobby_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lobby_queue_items');
        Schema::dropIfExists('lobby_members');
        Schema::dropIfExists('lobbies');
    }
    };
