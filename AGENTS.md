# AGENTS.md

## Cursor Cloud specific instructions

This is a standard Laravel 13 skeleton app (PHP 8.3, SQLite, Vite + Tailwind v4).

### Services
- **Web/app server**: `php artisan serve` (HTTP, default port 8000). Routes in `routes/web.php`; `/` renders the `welcome` view.
- **Vite dev server**: `npm run dev` (frontend asset HMR). Not required if built assets exist (`npm run build`).
- The full dev stack (`composer dev`) runs server + queue + log tailer (`pail`) + Vite concurrently. For most work, `php artisan serve` alone is enough.

### Standard commands (already defined in `composer.json` / `package.json`)
- Lint: `./vendor/bin/pint` (use `./vendor/bin/pint --test` to check without writing).
- Tests: `php artisan test` (PHPUnit, config in `phpunit.xml`).
- Build: `npm run build`. Dev assets: `npm run dev`.

### Non-obvious caveats
- Console output for Pint and `artisan test` is rendered as JSON (the `laravel/pao` dev package overrides the default reporters); `{"result":"passed"}` means success.
- The app uses SQLite at `database/database.sqlite`. This file plus `.env` are gitignored. If starting fresh (no snapshot), create them before running the server: `cp .env.example .env && php artisan key:generate && touch database/database.sqlite && php artisan migrate`.
- `phpunit.xml` runs tests against an in-memory SQLite DB, so tests do not touch `database/database.sqlite`.
- Reinstalling Composer/npm deps does not require restarting `php artisan serve` for PHP autoload changes to most app code, but new packages / config changes may need `php artisan config:clear`.
