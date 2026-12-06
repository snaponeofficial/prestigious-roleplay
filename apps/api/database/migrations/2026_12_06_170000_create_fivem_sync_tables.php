<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('characters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->char('external_ref_hash', 64)->unique();
            $table->string('first_name')->nullable();
            $table->string('last_name')->nullable();
            $table->string('occupation')->nullable()->index();
            $table->unsignedBigInteger('playtime_seconds')->default(0)->index();
            $table->boolean('is_public')->default(false)->index();
            $table->timestamp('first_seen_at')->nullable();
            $table->timestamp('last_active_at')->nullable()->index();
            $table->timestamps();
        });

        Schema::create('player_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('character_id')->nullable()->constrained()->nullOnDelete();
            $table->string('server_session_id')->unique();
            $table->char('player_ref_hash', 64)->index();
            $table->timestamp('connected_at')->index();
            $table->timestamp('disconnected_at')->nullable()->index();
            $table->unsignedBigInteger('duration_seconds')->default(0);
            $table->json('metadata')->nullable();
            $table->timestamps();
        });

        Schema::create('server_statistics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('server_status_id')->constrained()->cascadeOnDelete();
            $table->timestamp('recorded_at')->index();
            $table->unsignedInteger('players_online');
            $table->unsignedInteger('max_players');
            $table->decimal('availability_percent', 5, 2)->nullable();
            $table->timestamps();
            $table->index(['server_status_id', 'recorded_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('server_statistics');
        Schema::dropIfExists('player_sessions');
        Schema::dropIfExists('characters');
    }
};
