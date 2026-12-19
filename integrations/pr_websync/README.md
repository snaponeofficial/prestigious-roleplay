# pr_websync

FiveM resource that synchronizes heartbeat, population, character selection, sessions, playtime, leaderboard data, and the local GTA character portrait with the Prestigious City Laravel API.

It also forwards txAdmin restart countdown/completion events to the Discord Automation Center over the same signed server-only channel. Other server resources can safely request promotional announcements:

```lua
exports['pr_websync']:announceHappyHour('Double rewards until 10 PM', 'happy-hour-2026-12-19')
exports['pr_websync']:announceBonusRewards('Weekend grinding bonus', 'weekend-bonus-2026-51')
```

Always pass a stable, unique occurrence ID when available. Laravel uses it to prevent duplicate Discord posts.

## Requirements

- OneSync
- ESX
- HTTPS for every non-loopback API URL
- Correct server time (NTP), because signed requests expire after five minutes

## Installation

1. Copy `pr_websync` into the server resources directory.
2. Generate separate random values for `FIVEM_SYNC_KEY`, `FIVEM_SYNC_SECRET`, and `FIVEM_IDENTIFIER_PEPPER` in the API environment.
3. Configure the server-only convars shown below. The identifier pepper stays in Laravel and is never copied to FiveM.
4. Set synchronization intervals and optional restart information in `config.lua`.
5. Add `ensure pr_websync` after `ensure es_extended` in `server.cfg`.

```cfg
set pr_websync_url "https://your-api.example/api/v1"
set pr_websync_key "replace-with-sync-key"
set pr_websync_secret "replace-with-sync-secret"
set pr_websync_instance "main"
set pr_websync_version "1.0.0"
ensure pr_websync
```

Never place these credentials in a client script or a public repository. Restrict access to `server.cfg`, require HTTPS, and rotate both sync credentials if the FiveM server files are exposed.

## Request security

Every request includes a key, timestamp, unique nonce, and HMAC-SHA256 signature over the exact JSON request body. Laravel rejects invalid signatures, requests older than the configured clock window, and replayed nonces. Player and character identifiers are immediately transformed into keyed, irreversible hashes before database storage.

## ESX mapping

- `xPlayer.identifier` → keyed `characters.external_ref_hash`
- ESX first/last name → `characters.first_name` and `characters.last_name`
- `xPlayer.getJob().name` → `characters.occupation`
- connection lifecycle → `player_sessions`

New characters are public by default and appear in public player listings and leaderboards after their first synchronization. Staff can hide a character by setting `characters.is_public` to `0`.

## Public leaderboards

The resource synchronizes cash plus bank balance for the Richest leaderboard and verified playtime for Most Active. Most Wanted reads the first numeric ESX player-data or metadata key listed in `Config.WantedScoreFields`; add the key used by your justice resource when necessary. Online characters refresh these values every five minutes.

The private website profile can also synchronize kills, deaths, properties, vehicles, and achievements. Map your resources' ESX player-data or metadata keys in `Config.KillFields`, `Config.DeathFields`, `Config.PropertyFields`, `Config.VehicleFields`, and `Config.AchievementFields`. Missing values remain visibly unsynchronized; the website does not invent zeroes. Property, vehicle, finance, occupation, and wanted data are excluded from the public-profile endpoint.

Standalone combat tracking is enabled in `shared/combat_config.lua`. It detects each local-player death, validates and deduplicates it on the FiveM server, and sends persistent kill/death deltas through the signed API queue. NPC and suicide deaths increase deaths without awarding a player kill. Set `PCRCombatConfig.Enabled = false` if another resource owns combat statistics; the configured `KillFields` and `DeathFields` are then used instead.

Leaderboard values are returned publicly only when `characters.is_public` is enabled. Raw identifiers, inventories, account details, and private characters are never included.

## Website account linking

Account linking is automatic. When a player joins with Discord running, the resource submits the server-observed `discord:` identifier through the signed API channel. Discord OAuth hashes the verified Discord account with the same private pepper and attaches matching characters without accepting identifiers from the browser.

If the ESX player object exposes an HTTPS profile URL in `profile`, `profile_picture`, or `avatar_url`, the resource synchronizes it as the character avatar. A newly captured GTA portrait replaces that character's stored avatar and updates the linked website profile; Discord avatars are never copied into player profiles.

## Automatic GTA character portrait

After ESX loads a character, the client registers the same ped-headshot texture used by GTA profile interfaces, converts it to a JPEG inside the resource NUI, and sends it to the server. Only the server can submit the image through the signed API channel. Laravel validates the decoded image, stores it under `storage/app/public/character-avatars`, and exposes it through the website avatar proxy.

Players can refresh the portrait after changing appearance with:

```text
/refreshavatar
```

Appearance resources can also call the client export after saving a skin:

```lua
exports['pr_websync']:captureCharacterAvatar()
```

Avatar capture settings are in `shared/avatar_config.lua`. The HMAC credentials remain in the server-only `config.lua` and are never loaded by the client.
