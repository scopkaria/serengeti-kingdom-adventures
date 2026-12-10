<?php

namespace App\Console\Commands;

use App\Models\Tour;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

/**
 * One-off repair for a specific historical bug: before ClientToursSeeder was fixed to
 * delete old tours before creating new ones, running it a second time made a new
 * tour's slug collide with the old (soon-deleted) tour of the same name, so Spatie's
 * uniqueness check suffixed it "-2" to keep it unique. That tour has been reachable
 * only at the ugly suffixed URL ever since, while the real, clean URL sat behind a
 * stale redirect to its listing page. This restores each tour's intended clean slug
 * wherever a "-N" duplicate is squatting on it instead.
 */
class FixDuplicateTourSlugs extends Command
{
    protected $signature = 'tours:fix-duplicate-slugs';

    protected $description = 'Restore a tour\'s clean slug when a leftover "-2"/"-3" duplicate is squatting on it';

    /**
     * The client catalogue's intended slugs (see ClientToursSeeder::tours()).
     *
     * @var array<int, string>
     */
    protected array $expectedSlugs = [
        'west-kilimanjaro-safari-tour',
        'kilimanjaro-mountain-tour',
        'ngorongoro-crater-tarangire-safari-7-days',
        'ngorongoro-crater-lake-manyara-tarangire-safari-8-days',
        'southern-serengeti-ngorongoro-lake-manyara-safari-8-days',
        'southern-serengeti-ngorongoro-manyara-tarangire-safari-10-days',
        'northern-serengeti-ngorongoro-tarangire-safari-9-days',
        'northern-central-serengeti-ngorongoro-safari-9-days',
        'northern-central-serengeti-ngorongoro-tarangire-safari-11-days',
        'zanzibar-archipelago-of-islands',
    ];

    public function handle(): int
    {
        $fixed = 0;

        foreach ($this->expectedSlugs as $clean) {
            if (Tour::where('slug', $clean)->exists()) {
                continue;
            }

            $squatter = Tour::where('slug', 'like', "{$clean}-%")
                ->get()
                ->first(fn (Tour $tour) => preg_match('/^'.preg_quote($clean, '/').'-\d+$/', $tour->slug) === 1);

            if (! $squatter) {
                $this->warn("No tour found for expected slug '{$clean}' — nothing to fix here, skipping.");

                continue;
            }

            $this->line("Renaming '{$squatter->slug}' back to '{$clean}'");
            $squatter->slug = $clean;
            $squatter->save();
            $fixed++;
        }

        Cache::forget('redirects.map');

        $this->info("Done. Fixed {$fixed} tour slug(s).");

        return self::SUCCESS;
    }
}
