<?php

namespace App\Console\Commands;

use App\Models\Accommodation;
use App\Models\BlogPost;
use App\Models\Destination;
use App\Models\Page;
use App\Models\Redirect;
use App\Models\Tour;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

/**
 * Repairs a specific class of data bug: a redirect whose "from" path is now the live
 * URL of a real tour, destination, page, accommodation, or blog post. Live content
 * always wins over a stale redirect — visiting that URL should show the record, not
 * bounce away from it. This can happen if a one-time content seeder (see
 * ClientToursSeeder) is ever accidentally run more than once.
 */
class PruneCollidingRedirects extends Command
{
    protected $signature = 'redirects:prune-colliding';

    protected $description = 'Delete redirects whose "from" path is now the live URL of an actual tour, destination, page, accommodation, or blog post';

    public function handle(): int
    {
        $checks = [
            'tours' => fn (string $slug) => Tour::where('slug', $slug)->whereIn('type', ['safari', 'combo'])->exists(),
            'trekking' => fn (string $slug) => Tour::where('slug', $slug)->where('type', 'trekking')->exists(),
            'zanzibar' => fn (string $slug) => Tour::where('slug', $slug)->where('type', 'zanzibar')->exists(),
            'destinations' => fn (string $slug) => Destination::where('slug', $slug)->exists(),
            'accommodation' => fn (string $slug) => Accommodation::where('slug', $slug)->exists(),
            'blog' => fn (string $slug) => BlogPost::where('slug', $slug)->exists(),
        ];

        $pruned = 0;

        foreach (Redirect::all() as $redirect) {
            $path = trim($redirect->from_path, '/');
            [$prefix, $slug] = array_pad(explode('/', $path, 2), 2, null);

            $collides = $slug !== null
                ? (isset($checks[$prefix]) && $checks[$prefix]($slug))
                : Page::where('slug', $prefix)->exists();

            if (! $collides) {
                continue;
            }

            $this->line("Removing redirect that now traps live content: /{$path}");
            $redirect->delete();
            $pruned++;
        }

        Cache::forget('redirects.map');

        $this->info("Done. Pruned {$pruned} colliding redirect(s).");

        return self::SUCCESS;
    }
}
