<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\LinkedAccount;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class DiscordOAuthController extends Controller
{
    public function redirect(Request $request): JsonResponse
    {
        $request->validate(['return_url' => ['nullable', 'url', 'max:500']]);
        $this->assertConfigured();
        $state = Str::random(64);
        Cache::put($this->stateKey($state), true, now()->addMinutes(10));
        $query = http_build_query([
            'client_id' => config('services.discord.client_id'),
            'redirect_uri' => config('services.discord.redirect_uri'),
            'response_type' => 'code',
            'scope' => 'identify guilds.members.read',
            'state' => $state,
        ]);

        return response()->json(['data' => ['authorization_url' => 'https://discord.com/oauth2/authorize?'.$query]]);
    }

    public function callback(Request $request): JsonResponse
    {
        $data = $request->validate(['code' => ['required', 'string', 'max:500'], 'state' => ['required', 'string', 'size:64']]);
        $this->assertConfigured();
        abort_unless(Cache::pull($this->stateKey($data['state'])), 419, 'The Discord authorization session has expired.');

        $tokenResponse = Http::asForm()->acceptJson()->post('https://discord.com/api/oauth2/token', [
            'client_id' => config('services.discord.client_id'),
            'client_secret' => config('services.discord.client_secret'),
            'grant_type' => 'authorization_code',
            'code' => $data['code'],
            'redirect_uri' => config('services.discord.redirect_uri'),
        ]);
        abort_unless($tokenResponse->successful(), 502, 'Discord rejected the authorization exchange.');
        $accessToken = $tokenResponse->json('access_token');
        $discord = $this->discord($accessToken);
        $discordUser = $discord->get('https://discord.com/api/v10/users/@me')->throw()->json();

        $member = null;
        $guildId = config('services.discord.guild_id');
        if ($guildId) {
            $memberResponse = $discord->get("https://discord.com/api/v10/users/@me/guilds/{$guildId}/member");
            if (config('services.discord.require_guild_membership')) {
                abort_unless($memberResponse->successful(), 403, 'Join the community Discord before signing in.');
            }
            $member = $memberResponse->successful() ? $memberResponse->json() : null;
        }

        $user = DB::transaction(function () use ($discordUser, $member) {
            $linked = LinkedAccount::query()->where('provider', 'discord')->where('provider_user_id', $discordUser['id'])->first();
            $user = $linked?->user ?? User::query()->create([
                'name' => $discordUser['global_name'] ?? $discordUser['username'],
                'email' => 'discord-'.$discordUser['id'].'@accounts.invalid',
                'password' => Hash::make(Str::random(64)),
            ]);
            $role = Role::query()->where('slug', 'player')->first();
            if ($role) {
                $user->roles()->syncWithoutDetaching([$role->id]);
            }
            $this->syncDiscordRoles($user, $member['roles'] ?? []);
            $avatar = empty($discordUser['avatar']) ? null : "https://cdn.discordapp.com/avatars/{$discordUser['id']}/{$discordUser['avatar']}.png";
            $metadata = ['username' => $discordUser['username'], 'global_name' => $discordUser['global_name'] ?? null, 'avatar_url' => $avatar, 'guild_roles' => $member['roles'] ?? []];
            LinkedAccount::query()->updateOrCreate(
                ['provider' => 'discord', 'provider_user_id' => $discordUser['id']],
                ['user_id' => $user->id, 'metadata' => $metadata, 'verified_at' => now()],
            );
            $user->playerProfile()->updateOrCreate([], ['display_name' => $discordUser['global_name'] ?? $discordUser['username'], 'avatar_url' => $avatar]);

            return $user;
        });

        $token = $user->createToken('discord-web', ['player'])->plainTextToken;

        return response()->json(['data' => ['user' => $user->load('playerProfile'), 'token' => $token]]);
    }

    private function discord(string $accessToken): PendingRequest
    {
        return Http::acceptJson()->withToken($accessToken)->retry(2, 250);
    }

    private function stateKey(string $state): string
    {
        return 'discord-oauth-state:'.hash('sha256', $state);
    }

    private function assertConfigured(): void
    {
        abort_unless(config('services.discord.client_id') && config('services.discord.client_secret') && config('services.discord.redirect_uri'), 503, 'Discord authentication is not configured.');
    }

    private function syncDiscordRoles(User $user, array $discordRoleIds): void
    {
        $roleMap = config('services.discord.role_map', []);
        if (! is_array($roleMap) || $roleMap === []) {
            return;
        }

        $managedRoles = Role::query()->whereIn('slug', array_values($roleMap))->get()->keyBy('slug');
        $user->roles()->detach($managedRoles->pluck('id'));
        $selectedSlugs = collect($discordRoleIds)->map(fn ($id) => $roleMap[(string) $id] ?? null)->filter()->unique();
        $user->roles()->attach($selectedSlugs->map(fn ($slug) => $managedRoles->get($slug)?->id)->filter());
    }
}
