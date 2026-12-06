# pr_websync

Server-only FiveM resource that synchronizes heartbeat, population, character selection, sessions, and playtime with the Prestigious City Laravel API.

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

Public visibility is never enabled by the resource. Staff must explicitly set `characters.is_public` after confirming the community privacy policy.

## Website account linking

Authenticated website players generate a temporary code from `/account`, then run `/linkweb CODE` while connected with the character they own. The resource submits the current server-side ESX identifier through the same signed API channel; no identifier is accepted from the browser or client script. Codes are single-use and expire after ten minutes.
