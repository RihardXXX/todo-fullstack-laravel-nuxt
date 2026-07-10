#!/usr/bin/env sh
set -e

# Ensure an environment file exists.
if [ ! -f .env ]; then
  cp .env.example .env
fi

# Generate an application key if one is not set.
if ! grep -q "^APP_KEY=base64:" .env; then
  php artisan key:generate --force
fi

# Build the package manifest (skipped during image build — needs .env).
php artisan package:discover --ansi

# Fresh SQLite database with schema and demo data on every start. Using
# migrate:fresh keeps the entrypoint idempotent — a plain migrate --seed would
# hit the unique email constraint and crash on `docker compose restart`.
touch database/database.sqlite
php artisan migrate:fresh --force --seed

# A few workers so the built-in server can handle the SPA + health checks.
export PHP_CLI_SERVER_WORKERS=4

exec php artisan serve --host=0.0.0.0 --port=8000
