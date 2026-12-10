<?php

namespace App\Console\Commands;

use App\Support\Seo\SeoAuditor;
use App\Support\Seo\SeoTarget;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('seo:analyze {page? : One page key, e.g. "home" or "tour:12"} {--locale=* : Only these languages}')]
#[Description('Analyse the SEO and readability of the public pages and save the scores')]
class AnalyzeSeo extends Command
{
    public function handle(SeoAuditor $auditor): int
    {
        $locales = $this->option('locale') ?: null;

        if ($key = $this->argument('page')) {
            $target = SeoTarget::fromKey($key);

            if (! $target) {
                $this->error("Unknown page \"{$key}\".");

                return self::FAILURE;
            }

            foreach ($auditor->audit($target, $locales) as $report) {
                $this->line(sprintf('%s [%s] SEO %s · Readability %s', $target->label(), $report->locale, $report->seo_score ?? '–', $report->readability_score ?? '–'));
            }

            return self::SUCCESS;
        }

        $bar = $this->output->createProgressBar(SeoTarget::all()->count());
        $count = $auditor->auditAll(fn () => $bar->advance());
        $bar->finish();
        $this->newLine();
        $this->info("Analysed {$count} pages.");

        return self::SUCCESS;
    }
}
