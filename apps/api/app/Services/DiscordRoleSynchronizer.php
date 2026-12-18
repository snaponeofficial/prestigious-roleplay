<?php

namespace App\Services;

use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class DiscordRoleSynchronizer
{
    public function sync(User $user, array $discordRoleIds): array
    {
        $roleMap = config('services.discord.role_map', []);
        if (! is_array($roleMap) || $roleMap === []) {
            return [];
        }

        $managedRoles = Role::query()->whereIn('slug', array_values($roleMap))->get()->keyBy('slug');
        $selectedSlugs = collect($discordRoleIds)
            ->map(fn ($id) => $roleMap[(string) $id] ?? null)
            ->filter()
            ->unique()
            ->values();
        $selectedRoleIds = $selectedSlugs
            ->map(fn ($slug) => $managedRoles->get($slug)?->id)
            ->filter()
            ->values();

        DB::transaction(function () use ($user, $managedRoles, $selectedRoleIds) {
            $user->roles()->detach($managedRoles->pluck('id'));
            $user->roles()->attach($selectedRoleIds);
        });

        return $selectedSlugs->all();
    }
}
