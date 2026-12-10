<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['announcements', 'patch_notes'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->string('discord_message_id')->nullable()->index();
                $table->timestamp('discord_published_at')->nullable();
                $table->text('discord_last_error')->nullable();
            });
        }
    }

    public function down(): void
    {
        foreach (['announcements', 'patch_notes'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->dropColumn(['discord_message_id', 'discord_published_at', 'discord_last_error']);
            });
        }
    }
};
