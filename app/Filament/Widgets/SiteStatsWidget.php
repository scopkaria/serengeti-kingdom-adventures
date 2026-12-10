<?php

namespace App\Filament\Widgets;

use App\Filament\Pages\SeoDashboard;
use App\Filament\Resources\BlogPosts\BlogPostResource;
use App\Filament\Resources\Inquiries\InquiryResource;
use App\Filament\Resources\Tours\TourResource;
use App\Filament\Resources\Travellers\TravellerResource;
use App\Models\BlogPost;
use App\Models\Inquiry;
use App\Models\SeoReport;
use App\Models\Tour;
use App\Models\Traveller;
use App\Support\Locales;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Carbon;

/**
 * The numbers that matter at a glance; each one opens the matching list.
 */
class SiteStatsWidget extends StatsOverviewWidget
{
    protected static bool $isLazy = false;

    protected static ?int $sort = -2;

    protected ?string $pollingInterval = null;

    /**
     * @return int|array<string, int>
     */
    protected function getColumns(): int|array
    {
        return ['default' => 1, 'md' => 3, 'xl' => 5];
    }

    protected function getStats(): array
    {
        $newEnquiries = Inquiry::query()->where('status', 'new')->count();
        $enquiriesThisMonth = Inquiry::query()->where('created_at', '>=', now()->startOfMonth())->count();
        $seo = SeoReport::query()->where('locale', Locales::default())->whereNotNull('seo_score')->avg('seo_score');
        $seoScore = $seo !== null ? (int) round($seo) : null;
        $latestPost = BlogPost::query()->where('is_published', true)->latest('published_at')->value('published_at');

        return [
            Stat::make('New enquiries', $newEnquiries)
                ->description("{$enquiriesThisMonth} received this month")
                ->descriptionIcon('heroicon-m-inbox-arrow-down')
                ->color($newEnquiries > 0 ? 'warning' : 'success')
                ->url(InquiryResource::getUrl()),
            Stat::make('Published tours', Tour::query()->where('is_published', true)->count())
                ->description(Tour::query()->where('is_published', false)->count().' drafts')
                ->descriptionIcon('heroicon-m-map')
                ->url(TourResource::getUrl()),
            Stat::make('Blog posts', BlogPost::query()->where('is_published', true)->count())
                ->description($latestPost ? 'Latest '.Carbon::parse($latestPost)->diffForHumans() : 'None published yet')
                ->descriptionIcon('heroicon-m-newspaper')
                ->url(BlogPostResource::getUrl()),
            Stat::make('Average SEO score', $seoScore !== null ? "{$seoScore}/100" : '—')
                ->description($seoScore !== null ? 'English pages' : 'Run an analysis')
                ->descriptionIcon('heroicon-m-chart-bar')
                ->color(SeoReport::color($seoScore))
                ->url(SeoDashboard::getUrl()),
            Stat::make('Wishlists', Traveller::query()->has('wishlist')->count())
                ->description('Travellers saving trips')
                ->descriptionIcon('heroicon-m-heart')
                ->url(TravellerResource::getUrl()),
        ];
    }
}
