<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('staff_members', function (Blueprint $table): void {
            $table->string('slug')->nullable()->unique()->after('display_name');
            $table->string('profile_tagline')->nullable()->after('description');
            $table->string('cover_image_url')->nullable()->after('avatar_url');
            $table->string('location')->nullable()->after('cover_image_url');
            $table->date('staff_since')->nullable()->after('location');
            $table->json('badges')->nullable()->after('staff_since');
            $table->json('specialties')->nullable()->after('badges');
            $table->json('social_links')->nullable()->after('specialties');
        });

        DB::table('staff_members')->orderBy('id')->get(['id', 'display_name'])->each(function (object $staff): void {
            $base = Str::slug($staff->display_name) ?: 'staff';
            $slug = $base;
            $suffix = 2;
            while (DB::table('staff_members')->where('slug', $slug)->exists()) {
                $slug = $base.'-'.$suffix++;
            }
            DB::table('staff_members')->where('id', $staff->id)->update(['slug' => $slug]);
        });
    }

    public function down(): void
    {
        Schema::table('staff_members', function (Blueprint $table): void {
            $table->dropUnique(['slug']);
            $table->dropColumn(['slug', 'profile_tagline', 'cover_image_url', 'location', 'staff_since', 'badges', 'specialties', 'social_links']);
        });
    }
};
