# Prestigious City Reborn

Official web and community platform for the Prestigious City Reborn Filipino FiveM roleplay community.

## Current status

Phases 1–5 foundations are implemented. The repository contains the responsive Next.js public website, Laravel 13 REST API, Sanctum authentication, granular permissions, content management, audit logs, an authenticated admin dashboard, live server statistics, privacy-controlled player profiles, Discord OAuth, verified character linking, private support tickets, applications, events, organization profiles, community surveys, public staff and streamer directories, the signed `pr_websync` FiveM resource, a support catalog linked to the exclusive donator Discord, and private owner finance records.

No live player, payment, or server values are simulated. Those surfaces remain clearly marked until their respective integrations are connected.

## Structure

```text
apps/
  web/                 Next.js 16 App Router frontend
  api/                 Laravel 13 REST API
integrations/
  pr_websync/          ESX/OneSync FiveM synchronization resource
idea.md                Product and technical specification
logo.png               Supplied brand asset
mokcup.png             Supplied visual reference
```

Planned integration directories will be introduced in the phase that owns them rather than as empty scaffolding.

## Start everything

Prerequisites: PHP 8.3+, Composer, Node.js 20+, and Bun 1.3+.

```bash
composer install --working-dir=apps/api
bun install --cwd apps/web
php apps/api/artisan migrate --seed
bun run dev
```

This builds the web app, then starts Laravel at [http://localhost:8000](http://localhost:8000), its queue worker, and the stable Next.js production server at [http://localhost:3000](http://localhost:3000). Press Ctrl+C once to stop everything. This production-style default avoids hot-reload module corruption when the site is accessed through a tunnel.

For active frontend development on localhost, opt into hot reload with `bun run dev:hot`.

For a stable tunneled or production-like session without development hot reload, build once and launch all three services with:

```bash
bun run build && bun run start
```

Create the initial administrator interactively:

```bash
cd apps/api
php artisan app:create-admin
```

For automated deployments, `INITIAL_ADMIN_NAME`, `INITIAL_ADMIN_EMAIL`, and `INITIAL_ADMIN_PASSWORD` can instead be supplied to the one-time database seeder.

The admin console is available at [http://localhost:3000/admin](http://localhost:3000/admin) after both applications are running.

Quality checks from the repository root:

```bash
bun run test
bun run lint
bun run build
```

## Data integrity

- Server values remain unavailable until the authenticated FiveM sync is configured.
- Official rules are not duplicated or rewritten until the source content has been imported and approved.
- Patch notes are not labeled as deployed without an authorized confirmation.
- The website does not collect payments or card details. Donation arrangements happen in the exclusive donator Discord and are recorded manually by authorized administrators.

## FiveM synchronization

See [`integrations/pr_websync/README.md`](integrations/pr_websync/README.md) for installation and server convars. The integration uses timestamped HMAC-SHA256 signatures, one-time nonces, batching, and exponential retry. Raw player identifiers are never stored by the website database.

The public `/leaderboards` route ranks opted-in characters by synchronized cash-plus-bank wealth, configured wanted points, verified playtime, and standalone combat kills. Categories and result limits can be controlled with the `LEADERBOARD_*` API environment values.

## Player and community systems

Players can manage public-profile visibility from `/account`, review recent sessions and notifications, and keep financial, vehicle, property, and session details private. Public profiles expose only approved gameplay information.

The `/community` hub includes whitelist/staff/gang/business/police/EMS applications, an event calendar, public department/gang/business profiles, and authenticated community voting. Authorized staff manage every module under **Admin → Community systems**; application status changes automatically create player notifications.

## Discord and player accounts

Create a Discord application, then set its OAuth redirect to `http://localhost:3000/api/auth/discord/callback` locally (or the same path on the production web domain). Configure these API environment values:

```dotenv
DISCORD_CLIENT_ID=
DISCORD_CLIENT_SECRET=
DISCORD_REDIRECT_URI=http://localhost:3000/api/auth/discord/callback
DISCORD_ADMIN_REDIRECT_URI=http://localhost:3000/api/admin/auth/discord/callback
DISCORD_BOT_TOKEN=
DISCORD_GUILD_ID=
DISCORD_REQUIRE_GUILD_MEMBERSHIP=true
DISCORD_NOTIFICATION_CHANNEL_ID=
DISCORD_ROLE_MAP={"1574579292418080828":"administrator","1578796790998630541":"content-manager","1583213883777093694":"platinum-tier","1583213382864216094":"gold-tier","1580203330783809576":"bronze-tier","1583214307859238962":"business-owner","1583214201617522688":"donator","1574582128274972724":"citizen"}
```

`DISCORD_ROLE_MAP` maps Discord role IDs to existing application role slugs. The API scans the guild every five minutes, securely matches members to Discord identifiers received from FiveM, creates their website link without requiring a website sign-in, automatically adds or removes mapped roles, and exposes approved community badges on linked character profiles. Enable **Server Members Intent** for the bot in the Discord Developer Portal and add the bot to the configured guild. Members must have joined FiveM at least once with Discord running before they can be matched safely. Keep the bot token and OAuth secret server-side only. The root `bun run dev` and `bun run start` commands already run Laravel's scheduler; on another deployment, run `php artisan schedule:work` or invoke `php artisan schedule:run` from cron every minute.

Add both redirect URIs to the Discord application's OAuth2 settings. The player callback creates a private player session; the admin callback only creates an eight-hour administration session when a synchronized Discord role grants `dashboard.view`.

When a player joins FiveM with Discord running, the signed server resource synchronizes the server-observed Discord identifier. Signing in at `/account` then finds matching characters automatically; no link command or browser-supplied identifier is used. The integration automatically captures the GTA ped portrait used by profile interfaces and uses it for website character avatars; Discord avatars are not used.

## Discord announcement and patch-note publishing

Create two Discord webhooks in the channels that should receive announcements and patch notes. Sign in to `/admin/settings`, then configure each webhook independently. The settings panel controls the webhook display name, avatar, embed colors, website-link labels, optional role mention, and whether newly published content is sent automatically.

Webhook URLs are encrypted with `APP_KEY`, stored only in Laravel, and never returned to the browser. Keep the same `APP_KEY` after saving them or enter the webhook URLs again. Set `FRONTEND_URL` to the public website origin so embed titles and “Continue on the website” links open the exact announcement or patch note. Discord delivery runs through Laravel's queue, so keep the queue worker running; the root `bun run dev` and `bun run start` commands already include it.

## Rules handbook and staff profiles

Synchronize the RP rules from the official Prestigious Roleplay GitBook with `php artisan rules:sync-gitbook` or from **Admin → RP rules**. Imported sections remain editable and publishable in the admin panel. Staff directory entries and their individual `/community/staff/{slug}` profiles are managed under **Admin → Staff profiles**.

## Donator Discord and private finance

Configure the exclusive donator Discord invite in the Laravel environment:

```dotenv
DONATOR_DISCORD_INVITE_URL=https://discord.gg/your-invite
```

Support packages are public at `/donations`, and their action buttons open the configured Discord invite. There is no payment gateway or checkout endpoint. Donor identities, manual references, income, refunds, expenses, and available balance are available only at `/admin/finance` to `super-administrator`, `management`, and `administrator` roles. There is no public fund-transparency endpoint.

## Next milestone

Phase 6 covers security testing, performance optimization, responsive testing, backups, and production deployment documentation.
