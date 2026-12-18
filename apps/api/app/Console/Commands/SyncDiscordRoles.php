<?php

namespace App\Console\Commands;

use App\Models\LinkedAccount;
use App\Services\DiscordRoleSynchronizer;
use Illuminate\Console\Command;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

class SyncDiscordRoles extends Command
{
    protected $signature = 'discord:sync-roles {--user= : Sync only one website user ID}';

    protected $description = 'Synchronize configured website roles for linked Discord members';

    public function handle(DiscordRoleSynchronizer $roles): int
    {
        $botToken = config('services.discord.bot_token');
        $guildId = config('services.discord.guild_id');
        $roleMap = config('services.discord.role_map', []);

        if (! $botToken || ! $guildId || ! is_array($roleMap) || $roleMap === []) {
            $this->error('Discord bot token, guild ID, and role map must be configured.');

            return self::FAILURE;
        }

        $synced = 0;
        $skipped = 0;
        $query = LinkedAccount::query()
            ->where('provider', 'discord')
            ->with('user')
            ->when($this->option('user'), fn ($query, $userId) => $query->where('user_id', $userId));

        $query->chunkById(100, function ($accounts) use ($guildId, $roles, &$synced, &$skipped) {
            foreach ($accounts as $account) {
                if (! $account->user) {
                    $skipped++;

                    continue;
                }

                $response = $this->discord()->get("https://discord.com/api/v10/guilds/{$guildId}/members/{$account->provider_user_id}");
                if (! $response->successful() && $response->status() !== 404) {
                    report(new \RuntimeException("Discord role sync failed for linked account {$account->id} with status {$response->status()}."));
                    $skipped++;

                    continue;
                }

                $discordRoleIds = $response->successful() ? $response->json('roles', []) : [];
                $roles->sync($account->user, is_array($discordRoleIds) ? $discordRoleIds : []);
                $account->update([
                    'metadata' => [
                        ...($account->metadata ?? []),
                        'guild_roles' => $discordRoleIds,
                        'roles_synced_at' => now()->toIso8601String(),
                    ],
                ]);
                $synced++;
            }
        });

        $this->info("Discord roles synchronized for {$synced} account(s); {$skipped} skipped.");

        return $skipped > 0 ? self::FAILURE : self::SUCCESS;
    }

    private function discord(): PendingRequest
    {
        return Http::acceptJson()
            ->withHeaders(['Authorization' => 'Bot '.config('services.discord.bot_token')])
            ->retry(2, 250);
    }
}
