<?php

namespace App\Console\Commands;

use App\Filament\Pages\ManageAccommodationPage;
use App\Filament\Pages\ManageBlogPage;
use App\Filament\Pages\ManageDestinationsPage;
use App\Filament\Pages\ManageHomepage;
use App\Filament\Pages\ManageToursPages;
use App\Models\Accommodation;
use App\Models\BlogPost;
use App\Models\Destination;
use App\Models\Mountain;
use App\Models\MountainRoute;
use App\Models\Page;
use App\Models\TeamMember;
use App\Models\Tour;
use App\Models\TourCategory;
use App\Support\Locales;
use App\Support\Translation\ContentTranslator;
use App\Support\Translation\TranslationFailed;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

/**
 * Translates all site content from English into the other site languages with the Claude
 * API. Safe to stop and re-run: anything already translated is skipped (unless --force),
 * so an interrupted or rate-limited run simply continues where it left off.
 */
class TranslateContent extends Command
{
    protected $signature = 'content:translate
        {--locale=* : Languages to translate into (default: every non-English site language)}
        {--only=* : Limit to content types: tours, destinations, accommodations, blog, pages, team, categories, settings}
        {--force : Re-translate content that already has a translation}';

    protected $description = 'Translate tours, destinations, lodges, blog posts, pages and site text into French, German and Spanish';

    /**
     * @var array<string, class-string<Model>>
     */
    public const MODELS = [
        'destinations' => Destination::class,
        'tours' => Tour::class,
        'accommodations' => Accommodation::class,
        'pages' => Page::class,
        'categories' => TourCategory::class,
        'team' => TeamMember::class,
        'blog' => BlogPost::class,
        'mountains' => Mountain::class,
        'mountain-routes' => MountainRoute::class,
    ];

    public function handle(ContentTranslator $translator): int
    {
        $locales = $this->option('locale') ?: array_values(array_diff(array_keys(Locales::all()), [Locales::default()]));
        $only = $this->option('only');
        $force = (bool) $this->option('force');
        $failures = 0;

        foreach ($locales as $locale) {
            if (! array_key_exists($locale, Locales::all()) || $locale === Locales::default()) {
                $this->error("[{$locale}] is not a translation language of this site.");

                return self::FAILURE;
            }
        }

        foreach ($locales as $locale) {
            $this->info('Translating into '.Locales::all()[$locale]['name'].'…');

            if (! $only || in_array('settings', $only, true)) {
                $failures += $this->attempt('site text (homepage, page heroes)', fn () => $translator->translateSettings(static::settingDefaults(), $locale, $force));
            }

            foreach (static::MODELS as $type => $class) {
                if ($only && ! in_array($type, $only, true)) {
                    continue;
                }

                $query = $class::query()->orderBy('id');

                // Hidden content is not worth paying to translate; it is translated if it is ever published again.
                if (Schema::hasColumn((new $class)->getTable(), 'is_published')) {
                    $query->where('is_published', true);
                }

                foreach ($query->cursor() as $record) {
                    $label = $type.' #'.$record->getKey().' '.($record->name ?? $record->title ?? '');
                    $failures += $this->attempt($label, fn () => $translator->translateModel($record, $locale, $force));
                }
            }
        }

        if ($failures > 0) {
            $this->warn("{$failures} item(s) could not be translated. Run the command again to retry them.");

            return self::FAILURE;
        }

        $this->info('All content is translated.');

        return self::SUCCESS;
    }

    /**
     * @param  callable(): int  $translate
     * @return int 1 on failure, 0 otherwise
     */
    protected function attempt(string $label, callable $translate): int
    {
        try {
            $count = $translate();
        } catch (TranslationFailed $exception) {
            $this->line("  <fg=red>failed</> {$label}: {$exception->getMessage()}");

            return 1;
        }

        if ($count > 0) {
            $this->line("  <fg=green>done</>   {$label} ({$count} fields)");
        }

        return 0;
    }

    /**
     * The translatable site text (homepage and listing-page copy), keyed by setting.
     *
     * @return array<string, string|null>
     */
    public static function settingDefaults(): array
    {
        return array_merge(
            ManageHomepage::defaults(),
            ManageToursPages::defaults(),
            ManageDestinationsPage::defaults(),
            ManageBlogPage::defaults(),
            ManageAccommodationPage::defaults(),
        );
    }
}
