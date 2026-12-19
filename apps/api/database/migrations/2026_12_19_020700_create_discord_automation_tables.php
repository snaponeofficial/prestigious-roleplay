<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('discord_webhook_destinations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name');
            $table->string('channel_label')->nullable();
            $table->text('webhook_url');
            $table->boolean('is_enabled')->default(true)->index();
            $table->unsignedInteger('cooldown_seconds')->default(900);
            $table->string('health_status')->default('untested')->index();
            $table->timestamp('last_success_at')->nullable();
            $table->timestamp('last_failure_at')->nullable();
            $table->text('last_error')->nullable();
            $table->timestamps();
        });

        Schema::create('discord_automation_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name');
            $table->string('event_key')->index();
            $table->string('trigger_type')->index();
            $table->boolean('is_enabled')->default(false)->index();
            $table->boolean('is_routine')->default(false)->index();
            $table->string('schedule_frequency')->nullable();
            $table->time('schedule_time')->nullable();
            $table->json('schedule_days')->nullable();
            $table->json('conditions')->nullable();
            $table->json('message_templates');
            $table->json('embed_config')->nullable();
            $table->unsignedInteger('cooldown_seconds')->default(3600);
            $table->time('quiet_hours_start')->nullable();
            $table->time('quiet_hours_end')->nullable();
            $table->string('mention_role_id')->nullable();
            $table->boolean('allow_role_mentions')->default(false);
            $table->unsignedInteger('last_template_index')->nullable();
            $table->timestamp('last_run_at')->nullable();
            $table->timestamp('next_run_at')->nullable()->index();
            $table->timestamps();
        });

        Schema::create('discord_automation_rule_destination', function (Blueprint $table) {
            $table->foreignId('discord_automation_rule_id')->constrained()->cascadeOnDelete();
            $table->foreignId('discord_webhook_destination_id')->constrained()->cascadeOnDelete();
            $table->primary(['discord_automation_rule_id', 'discord_webhook_destination_id']);
        });

        Schema::create('discord_automation_runs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('discord_automation_rule_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('discord_webhook_destination_id')->nullable()->constrained()->nullOnDelete();
            $table->string('idempotency_key')->unique();
            $table->string('event_key')->index();
            $table->string('status')->index();
            $table->string('discord_message_id')->nullable();
            $table->json('context')->nullable();
            $table->json('payload')->nullable();
            $table->text('error')->nullable();
            $table->unsignedInteger('attempts')->default(0);
            $table->timestamp('scheduled_for')->nullable()->index();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('failed_at')->nullable();
            $table->timestamps();
            $table->index(['discord_webhook_destination_id', 'created_at']);
        });

        $permissionId = DB::table('permissions')->insertGetId([
            'name' => 'Manage Discord automations',
            'slug' => 'discord-automations.manage',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $roleIds = DB::table('roles')->whereIn('slug', ['super-administrator', 'management', 'administrator', 'developer', 'content-manager'])->pluck('id');
        DB::table('permission_role')->insert($roleIds->map(fn ($roleId) => ['permission_id' => $permissionId, 'role_id' => $roleId])->all());
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $permissionId = DB::table('permissions')->where('slug', 'discord-automations.manage')->value('id');
        if ($permissionId) {
            DB::table('permission_role')->where('permission_id', $permissionId)->delete();
            DB::table('permissions')->where('id', $permissionId)->delete();
        }
        Schema::dropIfExists('discord_automation_runs');
        Schema::dropIfExists('discord_automation_rule_destination');
        Schema::dropIfExists('discord_automation_rules');
        Schema::dropIfExists('discord_webhook_destinations');
    }
};
