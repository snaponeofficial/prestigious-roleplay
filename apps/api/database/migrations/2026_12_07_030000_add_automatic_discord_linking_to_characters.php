<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('characters', function (Blueprint $table) {
            $table->char('discord_ref_hash', 64)->nullable()->index()->after('external_ref_hash');
            $table->string('avatar_url', 2048)->nullable()->after('occupation');
        });
    }

    public function down(): void
    {
        Schema::table('characters', function (Blueprint $table) {
            $table->dropColumn(['discord_ref_hash', 'avatar_url']);
        });
    }
};
