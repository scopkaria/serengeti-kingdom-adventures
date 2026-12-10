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

# Pick a PHP CLI that actually has pdo_mysql (on CloudLinux hosts ea-php8x often lacks extensions).
PHP="${PHP_BIN:-}"
if [ -z "$PHP" ]; then
    for c in /opt/alt/php84/usr/bin/php /opt/alt/php83/usr/bin/php ea-php84 ea-php83 php; do
        if command -v "$c" >/dev/null 2>&1 && "$c" -r 'exit(extension_loaded("pdo_mysql") ? 0 : 1);' 2>/dev/null; then
            PHP="$c"; break
        fi
    done
fi
[ -n "$PHP" ] || { echo "No PHP CLI with pdo_mysql found; set PHP_BIN" >&2; exit 1; }
echo "Using PHP: $PHP ($("$PHP" -r 'echo PHP_VERSION;'))"

# Copy a directory tree, skipping excluded paths; uses rsync when present, tar otherwise.
copy_tree() {
    local from="$1" to="$2"; shift 2
    mkdir -p "$to"
    if command -v rsync >/dev/null 2>&1; then
        local args=(); for e in "$@"; do args+=(--exclude="$e"); done
        rsync -a "${args[@]}" "$from"/ "$to"/
    else
        local args=(); for e in "$@"; do args+=(--exclude="./$e"); done
        tar -C "$from" "${args[@]}" -cf - . | tar -C "$to" -xf -
    fi
}

if [ "$SRC" != "$APP" ]; then
    mkdir -p "$APP"
    copy_tree "$SRC" "$APP" .git .env storage/app/public
fi

mkdir -p "$WEB"
copy_tree "$APP/public" "$WEB" index.php storage
cp "$APP/deploy/public_html.index.php" "$WEB/index.php"

# One copy of the media, kept as a real folder at public_html/storage: LiteSpeed (and other
# hardened servers) won't follow a symlink that points outside the document root. The app's
# public disk (storage/app/public) is a symlink to it instead, which PHP follows fine.
MEDIA="$WEB/storage"
DISK="$APP/storage/app/public"
[ -L "$MEDIA" ] && rm "$MEDIA"               # old layout: public_html/storage was the link
if [ -d "$DISK" ] && [ ! -L "$DISK" ]; then   # old layout: the photos are in the app
    if [ ! -e "$MEDIA" ]; then
        mv "$DISK" "$MEDIA"                    # same filesystem, so this is instant
    else
        cp -an "$DISK"/. "$MEDIA"/ && rm -rf "$DISK"
    fi
fi
mkdir -p "$MEDIA" "$(dirname "$DISK")"
ln -sfn "$MEDIA" "$DISK"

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
