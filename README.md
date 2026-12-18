# Statamic Clay

Statamic 6 addon (`cnj/statamic-clay`) for connecting a Statamic site (headless or Antlers/Blade, flat-file or Eloquent) to a Clay instance.

## Features

- **Control Panel pairing** — one-click pairing from Clay or via CLI, storing an encrypted per-site API secret with no `.env` edits required.
- **Ephemeral Live Previews** (`POST /api/clay/preview`) — generates in-memory Statamic Live Preview tokens without modifying Stache or disk.
- **Live Entry & Blueprint Inspection** (`POST /api/clay/entry`) — returns live entry values and blueprint field definitions.
- **Confirmed Content Updates** (`POST /api/clay/apply`) — validates against the entry's blueprint, checks for concurrent edit conflicts, supports Draft (Working Copy) or Publish mode, and returns previous values for rollback.

## Requirements

- PHP 8.3+
- Statamic 6.0+

## Installation

```bash
composer require cnj/statamic-clay
```

## Pairing

### Control Panel (recommended)

In your Clay project settings, enter your Statamic site URL and click **Connect Statamic**. You will be redirected to `/cp/clay/connect` in your Statamic Control Panel to review enabled capabilities and approve the connection.

### CLI

```bash
php artisan clay:connect https://your-clay-instance.example <one-time-pairing-token>
```

## Configuration

Capabilities (Live Preview, Entry Read, Apply, and Apply Mode) can be toggled at any time under **Tools → Clay** in the Statamic Control Panel.

You can optionally publish the config file to customize allowed collections or blocked fields:

```bash
php artisan vendor:publish --tag=clay-config
```

For stateless or multi-replica deployments, you may also configure the addon via environment variables:

```env
CLAY_ENABLED=true
CLAY_SECRET=your-64-char-secret
CLAY_PREVIEW_ENABLED=true
CLAY_ENTRY_READ_ENABLED=true
CLAY_APPLY_ENABLED=true
CLAY_APPLY_MODE=auto # auto | publish | draft
```

## Testing & Quality

```bash
composer test
```

Runs Laravel Pint, Rector (`--dry-run`), PHPStan (level 10), Pest type coverage (100%), and Pest unit/feature/architecture tests (100% line coverage).

## License

MIT
