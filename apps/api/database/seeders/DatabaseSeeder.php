<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $permissions = collect([
            'dashboard.view' => 'View admin dashboard',
            'announcements.manage' => 'Manage announcements',
            'patch-notes.manage' => 'Manage patch notes',
            'rules.manage' => 'Manage roleplay rules',
            'staff.manage' => 'Manage public staff profiles',
            'players.view' => 'View player records',
            'support.manage' => 'Manage support tickets',
            'finance.manage' => 'Manage financial records',
            'settings.manage' => 'Manage website settings',
            'users.manage' => 'Manage users and permissions',
            'audit-logs.view' => 'View audit logs',
            'discord-automations.manage' => 'Manage Discord automations',
        ])->map(fn (string $name, string $slug) => Permission::query()->updateOrCreate(['slug' => $slug], ['name' => $name]));

        $roleMap = [
            'super-administrator' => $permissions->keys()->all(),
            'management' => ['dashboard.view', 'announcements.manage', 'patch-notes.manage', 'rules.manage', 'staff.manage', 'players.view', 'support.manage', 'finance.manage', 'settings.manage', 'audit-logs.view', 'discord-automations.manage'],
            'developer' => ['dashboard.view', 'patch-notes.manage', 'settings.manage', 'audit-logs.view', 'discord-automations.manage'],
            'administrator' => ['dashboard.view', 'announcements.manage', 'patch-notes.manage', 'rules.manage', 'staff.manage', 'players.view', 'support.manage', 'finance.manage', 'settings.manage', 'audit-logs.view', 'discord-automations.manage'],
            'moderator' => ['dashboard.view', 'players.view', 'support.manage'],
            'support-staff' => ['dashboard.view', 'support.manage'],
            'finance-staff' => ['dashboard.view'],
            'content-manager' => ['dashboard.view', 'announcements.manage', 'patch-notes.manage', 'rules.manage', 'staff.manage', 'discord-automations.manage'],
            'player' => [],
            'citizen' => [],
            'donator' => [],
            'bronze-tier' => [],
            'gold-tier' => [],
            'platinum-tier' => [],
            'business-owner' => [],
        ];

        foreach ($roleMap as $slug => $grants) {
            $role = Role::query()->updateOrCreate(['slug' => $slug], ['name' => str($slug)->replace('-', ' ')->title(), 'is_system' => true]);
            $role->permissions()->sync($permissions->whereIn('slug', $grants)->pluck('id'));
        }

        $this->call(DonationPackageSeeder::class);
        $this->call(DiscordAutomationSeeder::class);

        if ($email = env('INITIAL_ADMIN_EMAIL')) {
            $password = env('INITIAL_ADMIN_PASSWORD');
            throw_unless($password, \RuntimeException::class, 'INITIAL_ADMIN_PASSWORD is required when INITIAL_ADMIN_EMAIL is configured.');
            $user = User::query()->updateOrCreate(['email' => $email], ['name' => env('INITIAL_ADMIN_NAME', 'Administrator'), 'password' => Hash::make($password)]);
            $adminRole = Role::query()->where('slug', 'super-administrator')->firstOrFail();
            $user->roles()->syncWithoutDetaching([$adminRole->id]);
        }
    }
}
