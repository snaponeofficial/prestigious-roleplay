# Discord Automation Center

The Automation Center is available at `/admin/discord/automations` to users with the `discord-automations.manage` permission. It stores Discord webhook URLs encrypted in Laravel and never returns webhook tokens to the browser.

## Deploy

1. Deploy the API and web changes together.
2. Run `php artisan migrate --force` and `php artisan db:seed --class=DiscordAutomationSeeder --force` in `apps/api`.
3. Keep the existing queue worker and scheduler running. The root `bun run start` command already starts both. For separate processes use `php artisan queue:work --tries=5` and `php artisan schedule:work`.
4. Copy the updated `integrations/pr_websync` resource to the FiveM server and restart it. Its existing HMAC credentials secure the automation-event endpoint.
5. Open Discord > Automations, add one or more webhook destinations, send a test, attach destinations to rules, then enable only the rules you want.

## API environment

```dotenv
DISCORD_AUTOMATION_TIMEZONE=Asia/Manila
DISCORD_AUTOMATION_WEBSITE_URL=https://prestigiousrp.niprosoft.xyz
DISCORD_AUTOMATION_CONNECT_URL=https://cfx.re/join/xmv9am
DISCORD_AUTOMATION_COMMUNITY_URL=https://discord.gg/9YJD8pWpn
DISCORD_AUTOMATION_OFFLINE_CONFIRM_MINUTES=3
DISCORD_AUTOMATION_LOW_POPULATION_THRESHOLD=10
```

Webhook URLs belong in the Automation Center, not `.env`, the Next.js app, or FiveM configuration. Laravel encrypts them using `APP_KEY`; back up that key and never rotate it without re-entering encrypted values.

## Operational notes

- Starter rules are seeded disabled. This prevents accidental posts during deployment.
- A server is marked offline only after signed heartbeats have stopped for the configured confirmation window.
- Routine posts are limited to one per destination every three hours. Each destination and rule also has its own cooldown.
- Promotional invitations are suppressed while the server is offline or restarting.
- `@everyone` and `@here` are neutralized. A specific role can be mentioned only after an administrator enables role mentions and supplies that role ID.
- Delivery runs are idempotent, queued, retried with backoff, and retained in execution history.
- txAdmin emits restart warnings at multiple countdown intervals; configure the restart rule cooldown if you want fewer Discord messages.

The txAdmin handlers use the official `txAdmin:events:scheduledRestart` and `txAdmin:events:serverShuttingDown` server events. Because an FXServer resource cannot receive events while the process is already down, confirmed heartbeat loss remains the durable source for offline detection.
