<?php

namespace App\Console\Commands;

use App\Models\Character;
use App\Models\LinkedAccount;
use App\Models\Role;
use App\Models\User;
use App\Services\DiscordRoleSynchronizer;
use Illuminate\Console\Command;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class SyncDiscordRoles extends Command
{
    protected $signature = 'discord:sync-roles {--user= : Sync only one website user ID}';

    protected $description = 'Discover linked FiveM members and synchronize their configured Discord roles';

    public function handle(DiscordRoleSynchronizer $roles): int
    {
        $botToken = config('services.discord.bot_token');
        $guildId = config('services.discord.guild_id');
        $roleMap = config('services.discord.role_map', []);

        if (! $botToken || ! $guildId || ! is_array($roleMap) || $roleMap === []) {
            $this->error('Discord bot token, guild ID, and role map must be configured.');

            return self::FAILURE;
        }

        if ($userId = $this->option('user')) {
            return $this->syncOneUser((int) $userId, (string) $guildId, $roles);
        }

        $members = $this->guildMembers((string) $guildId);
        if ($members === null) {
            return self::FAILURE;
        }

        $discovered = 0;
        foreach ($members as $member) {
            if ($this->provisionMember($member)) {
                $discovered++;
            }
        }

        $synced = 0;
        LinkedAccount::query()->where('provider', 'discord')->with('user')->chunkById(100, function ($accounts) use ($members, $roles, &$synced) {
            foreach ($accounts as $account) {
                if (! $account->user) {
                    continue;
                }

                $member = $members[(string) $account->provider_user_id] ?? null;
                $discordRoleIds = is_array($member['roles'] ?? null) ? $member['roles'] : [];
                $roles->sync($account->user, $discordRoleIds);
                $this->updateMetadata($account, $member, $discordRoleIds);
                $synced++;
            }
        });

        $this->info("Discord roles synchronized for {$synced} account(s); {$discovered} account(s) discovered from FiveM characters.");

        return self::SUCCESS;
    }

    private function syncOneUser(int $userId, string $guildId, DiscordRoleSynchronizer $roles): int
    {
        $account = LinkedAccount::query()->where('provider', 'discord')->where('user_id', $userId)->with('user')->first();
        if (! $account?->user) {
            $this->error('This website user does not have a linked Discord account.');

            return self::FAILURE;
        }

        $response = $this->discord()->get("https://discord.com/api/v10/guilds/{$guildId}/members/{$account->provider_user_id}");
        if (! $response->successful() && $response->status() !== 404) {
            $this->error("Discord returned status {$response->status()}.");

            return self::FAILURE;
        }

        $member = $response->successful() ? $response->json() : null;
        $discordRoleIds = is_array($member['roles'] ?? null) ? $member['roles'] : [];
        $roles->sync($account->user, $discordRoleIds);
        $this->updateMetadata($account, $member, $discordRoleIds);
        $this->info('Discord roles synchronized for 1 account.');

        return self::SUCCESS;
    }

    private function guildMembers(string $guildId): ?array
    {
        $members = [];
        $after = null;

        do {
            $response = $this->discord()->get("https://discord.com/api/v10/guilds/{$guildId}/members", array_filter([
                'limit' => 1000,
                'after' => $after,
            ]));
            if (! $response->successful()) {
                $this->error("Discord guild-member discovery returned status {$response->status()}. Ensure the bot is in the server and Server Members Intent is enabled.");

                return null;
            }

            $page = $response->json();
            if (! is_array($page)) {
                $this->error('Discord returned an invalid guild-member response.');

                return null;
            }

            foreach ($page as $member) {
                $discordId = (string) ($member['user']['id'] ?? '');
                if ($discordId !== '') {
                    $members[$discordId] = $member;
                }
            }
            $after = count($page) === 1000 ? (string) ($page[array_key_last($page)]['user']['id'] ?? '') : null;
        } while ($after);

        return $members;
    }

    private function provisionMember(array $member): bool
    {
        $discordId = (string) ($member['user']['id'] ?? '');
        $pepper = (string) config('integrations.fivem.identifier_pepper');
        if ($discordId === '' || $pepper === '' || LinkedAccount::query()->where('provider', 'discord')->where('provider_user_id', $discordId)->exists()) {
            return false;
        }

        $discordRefHash = hash_hmac('sha256', 'discord:'.$discordId, $pepper);
        $characters = Character::query()->where('discord_ref_hash', $discordRefHash)->get();
        if ($characters->isEmpty()) {
            return false;
        }

        return DB::transaction(function () use ($member, $discordId, $discordRefHash, $characters) {
            $ownerIds = $characters->pluck('user_id')->filter()->unique()->values();
            if ($ownerIds->count() > 1) {
                report(new \RuntimeException("Discord member {$discordId} has conflicting FiveM character owners."));

                return false;
            }

            $user = $ownerIds->isNotEmpty() ? User::query()->findOrFail($ownerIds->first()) : User::query()->create([
                'name' => $member['user']['global_name'] ?? $member['nick'] ?? $member['user']['username'] ?? 'Discord Citizen',
                'email' => 'discord-'.$discordId.'@accounts.invalid',
                'password' => Hash::make(Str::random(64)),
            ]);
            if ($user->linkedAccounts()->where('provider', 'discord')->exists()) {
                report(new \RuntimeException("Website user {$user->id} already has a different Discord account."));

                return false;
            }

            if ($playerRole = Role::query()->where('slug', 'player')->first()) {
                $user->roles()->syncWithoutDetaching([$playerRole->id]);
            }

            LinkedAccount::query()->create([
                'user_id' => $user->id,
                'provider' => 'discord',
                'provider_user_id' => $discordId,
                'metadata' => [
                    'username' => $member['user']['username'] ?? null,
                    'global_name' => $member['user']['global_name'] ?? null,
                    'guild_roles' => $member['roles'] ?? [],
                    'roles_synced_at' => now()->toIso8601String(),
                    'discovered_via' => 'fivem',
                ],
                'verified_at' => now(),
            ]);
            Character::query()->where('discord_ref_hash', $discordRefHash)->whereNull('user_id')->update(['user_id' => $user->id]);
            $profile = $user->playerProfile()->firstOrNew();
            $profile->display_name ??= $member['user']['global_name'] ?? $member['nick'] ?? $member['user']['username'] ?? null;
            $profile->avatar_url ??= $characters->pluck('avatar_url')->filter()->first();
            $profile->save();

            return true;
        });
    }

    private function updateMetadata(LinkedAccount $account, ?array $member, array $discordRoleIds): void
    {
        $account->update([
            'metadata' => [
                ...($account->metadata ?? []),
                'username' => $member['user']['username'] ?? $account->metadata['username'] ?? null,
                'global_name' => $member['user']['global_name'] ?? $account->metadata['global_name'] ?? null,
                'guild_roles' => $discordRoleIds,
                'roles_synced_at' => now()->toIso8601String(),
            ],
        ]);
    }

    private function discord(): PendingRequest
    {
        return Http::acceptJson()
            ->withHeaders(['Authorization' => 'Bot '.config('services.discord.bot_token')])
            ->retry(2, 250);
    }
}
