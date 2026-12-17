<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();
        $roles = [
            ['name' => 'Citizen', 'slug' => 'citizen', 'description' => 'Verified member of the Prestigious City community.'],
            ['name' => 'Donator', 'slug' => 'donator', 'description' => 'Community supporter.'],
            ['name' => 'Bronze VIP', 'slug' => 'bronze-tier', 'description' => 'Bronze VIP community supporter.'],
            ['name' => 'Gold VIP', 'slug' => 'gold-tier', 'description' => 'Gold VIP community supporter.'],
            ['name' => 'Platinum VIP', 'slug' => 'platinum-tier', 'description' => 'Platinum VIP community supporter.'],
            ['name' => 'Business Owner', 'slug' => 'business-owner', 'description' => 'Verified Prestigious City business owner.'],
        ];

        DB::table('roles')->upsert(
            array_map(fn (array $role) => [...$role, 'is_system' => true, 'created_at' => $now, 'updated_at' => $now], $roles),
            ['slug'],
            ['name', 'description', 'is_system', 'updated_at'],
        );
    }

    public function down(): void
    {
        DB::table('roles')->whereIn('slug', ['citizen', 'donator', 'bronze-tier', 'gold-tier', 'platinum-tier', 'business-owner'])->delete();
    }
};
