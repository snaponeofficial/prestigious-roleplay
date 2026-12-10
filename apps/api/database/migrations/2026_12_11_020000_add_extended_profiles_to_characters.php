<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('characters', function (Blueprint $table): void {
            $table->unsignedBigInteger('cash_balance')->nullable();
            $table->unsignedBigInteger('bank_balance')->nullable();
            $table->unsignedInteger('kills')->nullable()->index();
            $table->unsignedInteger('deaths')->nullable();
            $table->json('properties')->nullable();
            $table->json('vehicles')->nullable();
            $table->json('achievements')->nullable();
            $table->timestamp('profile_synced_at')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::table('characters', function (Blueprint $table): void {
            $table->dropColumn(['cash_balance', 'bank_balance', 'kills', 'deaths', 'properties', 'vehicles', 'achievements', 'profile_synced_at']);
        });
    }
};
