<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('characters', function (Blueprint $table) {
            $table->unsignedBigInteger('wealth')->nullable()->index()->after('playtime_seconds');
            $table->unsignedInteger('wanted_points')->nullable()->index()->after('wealth');
            $table->timestamp('leaderboard_synced_at')->nullable()->index()->after('wanted_points');
        });
    }

    public function down(): void
    {
        Schema::table('characters', function (Blueprint $table) {
            $table->dropColumn(['wealth', 'wanted_points', 'leaderboard_synced_at']);
        });
    }
};
