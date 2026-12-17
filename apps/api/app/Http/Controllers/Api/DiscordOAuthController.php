<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Character;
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
        $data = $request->validate(['purpose' => ['nullable', 'in:player,admin']]);
        $purpose = $data['purpose'] ?? 'player';
        $this->assertConfigured($purpose);
        $state = Str::random(64);
        Cache::put($this->stateKey($state), $purpose, now()->addMinutes(10));
        $query = http_build_query([
            'client_id' => config('services.discord.client_id'),
            'redirect_uri' => $this->redirectUri($purpose),
            'response_type' => 'code',
            'scope' => 'identify guilds.members.read',
            'state' => $state,
        ]);

        return response()->json(['data' => ['authorization_url' => 'https://discord.com/oauth2/authorize?'.$query]]);
    }

    public function callback(Request $request): JsonResponse
    {
        $data = $request->validate(['code' => ['required', 'string', 'max:500'], 'state' => ['required', 'string', 'size:64']]);
        $purpose = Cache::pull($this->stateKey($data['state']));
        abort_unless(in_array($purpose, ['player', 'admin'], true), 419, 'The Discord authorization session has expired.');
        $this->assertConfigured($purpose);

        $tokenResponse = Http::asForm()->acceptJson()->post('https://discord.com/api/oauth2/token', [
            'client_id' => config('services.discord.client_id'),
            'client_secret' => config('services.discord.client_secret'),
            'grant_type' => 'authorization_code',
            'code' => $data['code'],
            'redirect_uri' => $this->redirectUri($purpose),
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
            $discordRefHash = $this->privateHash('discord:'.$discordUser['id']);
            $characters = Character::query()->where('discord_ref_hash', $discordRefHash)->lockForUpdate()->get();
            $ownerIds = $characters->pluck('user_id')->filter()->unique()->values();
            abort_if($ownerIds->count() > 1, 409, 'These FiveM characters are linked to conflicting website accounts.');

            $linked = LinkedAccount::query()->where('provider', 'discord')->where('provider_user_id', $discordUser['id'])->first();
            $existingOwnerId = $ownerIds->first();
            abort_if($linked && $existingOwnerId && $linked->user_id !== $existingOwnerId, 409, 'This Discord account conflicts with an existing FiveM account link.');
            $user = $linked?->user ?? ($existingOwnerId ? User::query()->findOrFail($existingOwnerId) : User::query()->create([
                'name' => $discordUser['global_name'] ?? $discordUser['username'],
                'email' => 'discord-'.$discordUser['id'].'@accounts.invalid',
                'password' => Hash::make(Str::random(64)),
            ]));
            $role = Role::query()->where('slug', 'player')->first();
            if ($role) {
                $user->roles()->syncWithoutDetaching([$role->id]);
            }
            $this->syncDiscordRoles($user, $member['roles'] ?? []);
            $metadata = ['username' => $discordUser['username'], 'global_name' => $discordUser['global_name'] ?? null, 'guild_roles' => $member['roles'] ?? []];
            LinkedAccount::query()->updateOrCreate(
                ['provider' => 'discord', 'provider_user_id' => $discordUser['id']],
                ['user_id' => $user->id, 'metadata' => $metadata, 'verified_at' => now()],
            );
            Character::query()->where('discord_ref_hash', $discordRefHash)->whereNull('user_id')->update(['user_id' => $user->id]);

            $profile = $user->playerProfile()->firstOrNew();
            $profile->display_name ??= $discordUser['global_name'] ?? $discordUser['username'];
            $profile->avatar_url ??= $characters->pluck('avatar_url')->filter()->first();
            $profile->save();

            return $user;
        });

        $canAccessAdmin = $user->roles()->whereHas('permissions', fn ($query) => $query->where('slug', 'dashboard.view'))->exists();
        abort_if($purpose === 'admin' && ! $canAccessAdmin, 403, 'Your Discord roles do not grant administration access.');
        $token = $user->createToken($purpose === 'admin' ? 'discord-admin' : 'discord-web', [$purpose === 'admin' ? 'admin' : 'player'])->plainTextToken;

        return response()->json(['data' => ['user' => $user->load(['playerProfile', 'roles:id,name,slug']), 'token' => $token, 'purpose' => $purpose, 'can_access_admin' => $canAccessAdmin]]);
    }

    private function discord(string $accessToken): PendingRequest
    {
        return Http::acceptJson()->withToken($accessToken)->retry(2, 250);
    }

    private function stateKey(string $state): string
    {
        return 'discord-oauth-state:'.hash('sha256', $state);
    }

    private function assertConfigured(string $purpose): void
    {
        abort_unless(config('services.discord.client_id') && config('services.discord.client_secret') && $this->redirectUri($purpose), 503, 'Discord authentication is not configured.');
    }

    private function redirectUri(string $purpose): ?string
    {
        return $purpose === 'admin' ? config('services.discord.admin_redirect_uri') : config('services.discord.redirect_uri');
    }

    private function privateHash(string $value): string
    {
        return hash_hmac('sha256', $value, (string) config('integrations.fivem.identifier_pepper'));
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
