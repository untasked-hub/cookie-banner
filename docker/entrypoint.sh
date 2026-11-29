#!/bin/sh
set -eu
export APP_NAME="${APP_NAME:-CookieBanner}"
export APP_ENV="${APP_ENV:-production}"
mkdir -p bootstrap/cache storage/framework/cache storage/framework/sessions storage/framework/views storage/logs storage/app/public
# Platform does not execute release_command — migrate here with the migrator role.
# Fail loudly so a missing sessions/users table shows up in app_logs instead of a silent 500.
if [ -n "${MIGRATION_DATABASE_URL:-}" ]; then
  DB_URL="$MIGRATION_DATABASE_URL" php artisan migrate --force --no-interaction
fi
php artisan config:cache
php artisan route:cache
# Prefer built-in server for the slim footprint; swap to frankenphp/php-fpm if measured better.
# Use docker/router.php (not public/index.php) so existing files under public/ are served as-is.
# The Studio doctor probes the public embed route while serving its report.
export PHP_CLI_SERVER_WORKERS="${PHP_CLI_SERVER_WORKERS:-4}"
exec php -S 0.0.0.0:8080 -t public docker/router.php
