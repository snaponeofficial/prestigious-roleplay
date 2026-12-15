<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('player_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type')->default('general')->index();
            $table->string('title');
            $table->text('message');
            $table->string('action_url')->nullable();
            $table->timestamp('read_at')->nullable()->index();
            $table->timestamps();
        });

        Schema::create('community_applications', function (Blueprint $table) {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type')->index();
            $table->string('applicant_name');
            $table->string('discord_name')->nullable();
            $table->json('answers');
            $table->string('status')->default('submitted')->index();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('staff_notes')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('community_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('category')->default('community')->index();
            $table->longText('description');
            $table->string('venue')->nullable();
            $table->timestamp('starts_at')->index();
            $table->timestamp('ends_at')->nullable();
            $table->string('cover_image_url')->nullable();
            $table->string('registration_url')->nullable();
            $table->string('status')->default('draft')->index();
            $table->boolean('is_featured')->default(false)->index();
            $table->timestamps();
        });

        Schema::create('community_organizations', function (Blueprint $table) {
            $table->id();
            $table->string('kind')->index();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('tagline')->nullable();
            $table->longText('description');
            $table->string('logo_url')->nullable();
            $table->string('cover_image_url')->nullable();
            $table->string('leader_name')->nullable();
            $table->string('contact_url')->nullable();
            $table->json('highlights')->nullable();
            $table->boolean('is_recruiting')->default(false)->index();
            $table->boolean('is_public')->default(false)->index();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('community_surveys', function (Blueprint $table) {
            $table->id();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->string('status')->default('draft')->index();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->timestamps();
        });

        Schema::create('community_survey_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('community_survey_id')->constrained()->cascadeOnDelete();
            $table->string('label');
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('community_survey_votes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('community_survey_id')->constrained()->cascadeOnDelete();
            $table->foreignId('community_survey_option_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['community_survey_id', 'user_id']);
        });

        DB::table('permissions')->updateOrInsert(
            ['slug' => 'community.manage'],
            ['name' => 'Manage community systems', 'created_at' => now(), 'updated_at' => now()],
        );
        $permissionId = DB::table('permissions')->where('slug', 'community.manage')->value('id');
        $roleIds = DB::table('roles')->whereIn('slug', ['super-administrator', 'management', 'administrator', 'content-manager'])->pluck('id');
        foreach ($roleIds as $roleId) {
            DB::table('permission_role')->insertOrIgnore(['permission_id' => $permissionId, 'role_id' => $roleId]);
        }
    }

    public function down(): void
    {
        $permissionId = DB::table('permissions')->where('slug', 'community.manage')->value('id');
        if ($permissionId) {
            DB::table('permission_role')->where('permission_id', $permissionId)->delete();
            DB::table('permissions')->where('id', $permissionId)->delete();
        }
        Schema::dropIfExists('community_survey_votes');
        Schema::dropIfExists('community_survey_options');
        Schema::dropIfExists('community_surveys');
        Schema::dropIfExists('community_organizations');
        Schema::dropIfExists('community_events');
        Schema::dropIfExists('community_applications');
        Schema::dropIfExists('player_notifications');
    }
};
