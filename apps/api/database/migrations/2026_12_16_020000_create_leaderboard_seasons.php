<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leaderboard_seasons', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('slug')->unique();
            $t->enum('type', ['weekly', 'monthly', 'seasonal', 'special']);
            $t->enum('status', ['draft', 'active', 'finalized', 'archived'])->default('draft')->index();
            $t->timestamp('starts_at')->index();
            $t->timestamp('ends_at')->index();
            $t->timestamp('finalized_at')->nullable();
            $t->timestamps();
        });
        Schema::create('leaderboard_season_entries', function (Blueprint $t) {
            $t->id();
            $t->foreignId('leaderboard_season_id')->constrained()->cascadeOnDelete();
            $t->foreignId('character_id')->constrained()->cascadeOnDelete();
            $t->string('metric', 32);
            $t->unsignedBigInteger('baseline_value')->default(0);
            $t->unsignedBigInteger('final_value')->nullable();
            $t->unsignedBigInteger('score')->nullable()->index();
            $t->unsignedInteger('rank')->nullable()->index();
            $t->timestamps();
            $t->unique(['leaderboard_season_id', 'character_id', 'metric'], 'season_character_metric');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leaderboard_season_entries');
        Schema::dropIfExists('leaderboard_seasons');
    }
};
