# Exceptional Safaris

A Laravel-powered CMS and public website for [exceptionalsafaris.co.tz](https://exceptionalsafaris.co.tz) — a Tanzanian-owned safari operator. Content (tours, destinations, accommodation, blog posts) is managed by staff through a Filament admin panel, similar in spirit to WordPress but purpose-built for this business.

## Stack

- **Laravel 13** (PHP 8.4) — application framework
- **MySQL** — primary database
- **Filament 5** — admin panel (`/admin`)
- **Blade + Tailwind CSS 4 + Alpine.js** — server-rendered public site (no client-side framework hydration, for reliable SEO)
- **spatie/laravel-medialibrary** — image uploads and responsive conversions (`thumb`, `card`)
- **spatie/laravel-sitemap** — dynamic `/sitemap.xml`
- **spatie/laravel-sluggable** — clean, auto-generated URL slugs

## Local setup (WAMP)

1. Create a MySQL database and copy `.env.example` to `.env`, then set `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` to match.
   - **Note:** the `mysql` connection in `config/database.php` forces `'engine' => 'InnoDB'`. This WAMP install's MySQL defaults to MyISAM, which hits a "key too long" error on Laravel's default migrations under `utf8mb4` — don't remove that setting.
2. Install dependencies:
   ```
   composer install
   npm install
   ```
3. Generate an app key and run migrations:
   ```
   php artisan key:generate
   php artisan migrate
   ```
4. Link the public storage disk (required for uploaded/imported images to be served) and build frontend assets:
   ```
   php artisan storage:link
   npm run build
   ```
5. Create an admin user:
   ```
   php artisan make:filament-user
   ```
6. Serve the app (`php artisan serve` or your WAMP vhost).

## Content model

| Model | Notes |
|---|---|
| `Page` | Flexible content pages (About Us, Contact Us, etc.) at `/{slug}` |
| `Destination` | Parks/regions (Serengeti, Zanzibar, ...) |
| `Tour` | Safaris, treks, and Zanzibar packages in one table, distinguished by a `type` enum (`safari`/`trekking`/`zanzibar`/`combo`). Routes: `/tours`, `/trekking`, `/zanzibar`. Trekking-only extras: `max_altitude`, `fitness_requirements`, `what_to_bring`; itinerary days can also carry `camp`/`altitude`/`distance`/`hours`. |
| `Accommodation` | Lodges/camps/hotels, optionally linked to a `Destination` |
| `BlogPost` | Blog articles at `/blog/{slug}` |
| `Testimonial` | Guest reviews, optionally linked to a `Tour` |
| `TeamMember` | Shown on the About Us page |
| `Inquiry` | "Plan Safari" form submissions — a lightweight lead inbox in the admin, emailed to `contact_email` (see Settings) on submission |
| `Redirect` | `from_path` → `to_path` 301s, applied via `App\Http\Middleware\HandleRedirects` |
| `Setting` | Key/value site settings (contact info, social links) — edit at `/admin/manage-settings` |

Every content model (except `Testimonial`/`TeamMember`/`Inquiry`/`Redirect`) carries a shared set of SEO columns (`meta_title`, `meta_description`, `og_image`, `canonical_url`, `noindex`) added via the `Blueprint::macro('seoFields')` defined in `AppServiceProvider`, and a `HasSeo` trait (`app/Models/Concerns/HasSeo.php`) that provides sensible fallbacks when those are left blank.

## SEO

- `resources/views/components/seo.blade.php` renders title/meta/canonical/OG/Twitter tags on every page via `<x-layout>`.
- `app/Support/Seo.php` builds JSON-LD structured data (Organization, BreadcrumbList, TouristTrip, Article).
- `/sitemap.xml` and `/robots.txt` are generated dynamically (`App\Http\Controllers\SeoController`).

## Media Library

Filament has a **Media Library** section (`/admin/media-library-items`) that lists every uploaded image across the whole site — thumbnail, title, which record/collection it's attached to, size, upload date — with editable **title** and **alt text** (used site-wide for image `alt` attributes) and a delete action, similar to WordPress's Media screen.

Every content type's Edit page also has a **"Choose Featured Image" / "Choose Gallery Image" / etc.** button that opens a searchable grid of every previously uploaded image — pick one instead of re-uploading, and it's copied onto that record's collection (`Spatie\MediaLibrary\...\Media::copy()`, via `App\Livewire\MediaLibraryPicker` and the `HasMediaLibraryPickerActions` trait in `app/Filament/Concerns`).

## Content import

`php artisan app:import-legacy-content` (`app/Console/Commands/ImportLegacyContent.php`) pulls real content from the legacy WordPress database (see `wp_legacy` connection in `config/database.php`, configured via `WP_DB_*` env vars) — destinations and tour categories from WP taxonomies, tours/mountain-trek/accommodation/blog posts from their custom post types, and images copied directly from the WordPress `wp-content/uploads` folder on disk (`wpBasePath` in the command, currently the `wp-import/` folder — a fuller export of the same site, not committed to git). It's idempotent (safe to re-run) via `legacy_wp_id` columns and by skipping media files already attached, and also generates `Redirect` rows mapping old WordPress URLs to the new routes (paths that would shadow a real route, like the old `/zanzibar/` page, are skipped — see `RESERVED_PATHS` in the command).

Legacy content is often plain text with literal `\n`/CRLF line breaks rather than HTML (mountain-trek overviews, several static pages) — `formatPlainTextContent()` detects that and converts it into paragraphs, headings, and (for `Q: ... / A: ...` pairs, e.g. the FAQ page) native `<details>` accordion items.

**wp-import/**: drop a fuller WordPress export here (files + a `.sql` dump) to re-run the migration against newer content — it's outside `public/`, so it's never web-accessible, and it's gitignored. Import the SQL dump into its own MySQL database, point `WP_DB_DATABASE` at it, update `wpBasePath` in the command if the folder name changes, then re-run `php artisan app:import-legacy-content`.

## Deploying

Deployed to cPanel via Git Version Control (no server terminal access) — see [`deploy/DEPLOYMENT.md`](deploy/DEPLOYMENT.md) for the full one-time setup and how every future update ships (two clicks in cPanel). `.cpanel.yml` in the repo root defines the automated deploy steps.

## Production notes

- Set `MAIL_MAILER` (and SMTP credentials) in production — it defaults to the `log` driver locally, so inquiry notifications currently just land in `storage/logs/laravel.log` rather than being emailed. `NewInquiryReceived` is deliberately **not** queued, so it sends immediately without depending on a queue worker being run.
- Run `php artisan storage:link` on the production server too — uploaded/imported media is served from `public/storage`, a symlink to `storage/app/public`.
- `QUEUE_CONVERSIONS_BY_DEFAULT=false` is set in `.env` so Filament-uploaded images get their `thumb`/`card` conversions generated synchronously on upload, since this environment has no persistent queue worker running. Remove it (and run a queue worker) if that changes.

## Testing

```
php artisan test
```

`tests/Feature/AdminSmokeTest.php` exercises every Filament resource's list/create pages; `tests/Feature/ExampleTest.php` covers the homepage.
