#!/usr/bin/env bash
# Runs once when the Codespace is created: installs packages and builds a demo database.
set -e
cd "$(dirname "$0")/.."

composer install --no-interaction --prefer-dist

if [ ! -f .env ]; then
  cp .env.example .env
fi

# Use a local SQLite file so no database server is needed.
sed -i 's/^DB_CONNECTION=.*/DB_CONNECTION=sqlite/' .env
sed -i 's/^DB_DATABASE=.*/DB_DATABASE=database\/database.sqlite/' .env
sed -i 's/^DB_HOST=/# DB_HOST=/; s/^DB_PORT=/# DB_PORT=/; s/^DB_USERNAME=/# DB_USERNAME=/; s/^DB_PASSWORD=/# DB_PASSWORD=/' .env
sed -i 's/^APP_DEBUG=.*/APP_DEBUG=false/' .env

# Point APP_URL at the forwarded address of port 8000.
if [ -n "$CODESPACE_NAME" ] && [ -n "$GITHUB_CODESPACES_PORT_FORWARDING_DOMAIN" ]; then
  sed -i "s#^APP_URL=.*#APP_URL=https://${CODESPACE_NAME}-8000.${GITHUB_CODESPACES_PORT_FORWARDING_DOMAIN}#" .env
fi

grep -q '^APP_KEY=base64' .env || php artisan key:generate --force

touch database/database.sqlite
php artisan migrate:fresh --seed --force
