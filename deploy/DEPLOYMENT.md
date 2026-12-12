# Deploying Serengeti Kingdom Adventures to cPanel

The site deploys through cPanel's **Git™ Version Control**: it reads `.cpanel.yml`
and runs `deploy/deploy.sh` on every deploy. No terminal is needed.

How the pieces fit together:

- `~/serengeti-app`: the Laravel app (outside the web root, never browsable).
- `~/public_html`: the domain's document root. It gets a copy of `public/`, plus
  `deploy/public_html.index.php` as its `index.php`. If serengetikingdomadventures.com
  uses another document root (an addon domain), set `WEB_ROOT` in `deploy/deploy.sh`.
- `public_html/storage` is a symlink to `~/serengeti-app/storage/app/public` (uploaded photos).

`vendor/` and the built assets in `public/build/` are committed, so Composer and Node
are not needed on the server.

## One-time setup

1. **Clean the document root.** The domain currently shows an open directory listing
   with `cgi-bin/` and `php.ini`. Leave `cgi-bin/`, and keep `php.ini` if your host
   created it, but the site's `.htaccess` will replace the listing.
2. **PHP version.** cPanel → *MultiPHP Manager*: set the domain to **inherit**, then
   cPanel → *Select PHP Version*: **8.3** (its default extension set has everything).
   Do not pick `ea-php83` in MultiPHP Manager: on this host it lacks the extensions.
   Needed extensions: `openssl`, `pdo_mysql`, `mbstring`, `tokenizer`, `xml`, `ctype`, `json`,
   `bcmath`, `fileinfo`, `gd`, `intl`, `zip`.
3. **Database.** cPanel → *MySQL® Databases*: create a database and a user, and give
   the user **All Privileges** on it. Note the full (prefixed) names and the password.
4. **Email account.** cPanel → *Email Accounts*: create `info@serengetikingdomadventures.com`.
   Trip requests are sent from it.
5. **Git.** Push this project to a private GitHub repository. cPanel → *Git™ Version
   Control* → *Create*: clone URL `https://<token>@github.com/scopkaria/serengeti-kingdom-adventures.git`
   with a read-only fine-grained GitHub token for `scopkaria/serengeti-kingdom-adventures`
   (*Contents: Read-only*), repository path e.g. `repositories/serengeti`. This host has
   no SSH feature, so a GitHub deploy key cannot be used.
6. **First deploy.** *Manage* → *Pull or Deploy* → **Deploy HEAD Commit**. It copies the
   app to `~/serengeti-app`, then stops and asks for a `.env`.
7. **`.env`.** File Manager → `~/serengeti-app` → *New File* `.env`. Paste
   `deploy/.env.production.example` and fill in the database, mail password and
   `ADMIN_PASSWORD` (choose a strong one). Then **Deploy HEAD Commit** again: this
   creates the tables and your admin login.
8. **Content and photos** (kept out of Git, in `deploy/initial/` on the developer's PC):
   - phpMyAdmin → your database → *Import* → `serengeti-content.sql`.
   - File Manager → `~/serengeti-app/storage/app/public` → *Upload*
     `serengeti-media.zip` (171 MB) → *Extract* it there, then delete the zip.
9. Visit https://serengetikingdomadventures.com and log in at `/admin`.

## Locking the site (super admin)

Set `SUPER_ADMIN_EMAIL` and `SUPER_ADMIN_PASSWORD` in `~/serengeti-app/.env`, then
**Deploy HEAD Commit**: that account becomes the super admin (an existing account with
that email is upgraded, its password left as it is). Only a super admin sees
*Settings → Site Lock*. Locking shows a "temporarily unavailable" page, with your
message, to every visitor and to every other admin account, on the site and in the
admin. Super admins keep full access; sign in at `/scopz-login` (super admins only) to unlock.
Other admins sign in at `/login`, which is locked too while the site is locked.

## Every later update

Push to GitHub, then cPanel → Git™ Version Control → *Manage* → *Pull or Deploy* →
**Update from Remote**, then **Deploy HEAD Commit**.

## If something goes wrong

- **500 error**: read `~/serengeti-app/storage/logs/laravel.log` in File Manager.
  It is usually a wrong `.env` value.
- **Photos show as broken**: check that `public_html/storage` exists as a link and that
  `~/serengeti-app/storage/app/public` contains the numbered folders from the zip. If
  your host does not follow symlinks, copy the folder into `public_html/storage`
  instead, and repeat that after uploading new photos.
