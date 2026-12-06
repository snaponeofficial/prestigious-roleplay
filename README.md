# Prestigious City Reborn

Official web and community platform for the Prestigious City Reborn Filipino FiveM roleplay community.

## Current status

Phases 1–3 foundations are implemented. The repository contains the responsive Next.js public website, Laravel 13 REST API, Sanctum authentication, granular permissions, content management, audit logs, an authenticated admin dashboard, live server statistics, a privacy-aware player directory, and the signed `pr_websync` FiveM resource.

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

This starts Laravel at [http://localhost:8000](http://localhost:8000) and Next.js at [http://localhost:3000](http://localhost:3000). Press Ctrl+C once to stop both.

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
- Payments are not implemented until the applicable FiveM monetization and commerce requirements have been reviewed.

## FiveM synchronization

See [`integrations/pr_websync/README.md`](integrations/pr_websync/README.md) for installation and server convars. The integration uses timestamped HMAC-SHA256 signatures, one-time nonces, batching, and exponential retry. Raw player identifiers are never stored by the website database.

## Next milestone

Phase 4 adds Discord OAuth, verified account linking, support tickets, staff and streamer directories, and Discord notifications.
