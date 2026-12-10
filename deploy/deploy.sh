#!/bin/bash
# Deploys Serengeti Kingdom Adventures on cPanel (run by .cpanel.yml on every deploy).
#   App code:        ~/serengeti-app        (outside the web root, never browsable)
#   Web/domain root: ~/public_html          (override with WEB_ROOT=... if the domain
#                                             uses another document root)
# Run by hand from anywhere:  bash ~/serengeti-app/deploy/deploy.sh
set -euo pipefail

APP="${APP_ROOT:-$HOME/serengeti-app}"
WEB="${WEB_ROOT:-$HOME/public_html}"
SRC="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"

PHP="${PHP_BIN:-$(command -v ea-php84 || command -v ea-php83 || command -v php)}"

if [ "$SRC" != "$APP" ]; then
    mkdir -p "$APP"
    rsync -a --exclude='.git' --exclude='.env' --exclude='storage/app/public' "$SRC"/ "$APP"/
fi

mkdir -p "$WEB"
rsync -a --exclude='index.php' --exclude='storage' "$APP/public/" "$WEB/"
cp "$APP/deploy/public_html.index.php" "$WEB/index.php"

# One copy of the media: the domain's /storage is a symlink to the app's public disk.
mkdir -p "$APP/storage/app/public"
if [ -d "$WEB/storage" ] && [ ! -L "$WEB/storage" ]; then
    rm -rf "$WEB/storage"
fi
ln -sfn "$APP/storage/app/public" "$WEB/storage"

cd "$APP"

if [ ! -f .env ]; then
    echo "No .env in $APP yet: create it from deploy/.env.production.example, then deploy again." >&2
    exit 1
fi

if ! grep -q '^APP_KEY=base64:' .env; then
    "$PHP" artisan key:generate --force
fi
mkdir -p storage/framework/{cache/data,sessions,views} storage/logs bootstrap/cache
chmod -R 775 storage bootstrap/cache

"$PHP" artisan config:clear
"$PHP" artisan migrate --force
"$PHP" artisan cache:clear
"$PHP" artisan db:seed --class=AdminUserSeeder --force
"$PHP" artisan config:cache
"$PHP" artisan route:cache
"$PHP" artisan view:cache

echo "Deploy complete: $(git -C "$SRC" log -1 --format='%h %s' 2>/dev/null || echo 'no git metadata')"
