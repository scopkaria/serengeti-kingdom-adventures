<?php

namespace App\Filament\Widgets;

use App\Filament\Pages\ManageHomepage;
use App\Filament\Pages\SeoDashboard;
use App\Filament\Pages\UploadMedia;
use App\Filament\Resources\BlogPosts\BlogPostResource;
use App\Filament\Resources\Inquiries\InquiryResource;
use App\Filament\Resources\Tours\TourResource;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\Widget;

/**
 * The dashboard greeting with one-click shortcuts to the everyday tasks.
 */
class WelcomeWidget extends Widget
{
    protected static bool $isLazy = false;

    protected string $view = 'filament.widgets.welcome';

    protected static ?int $sort = -3;

    protected int|string|array $columnSpan = 'full';

    /**
     * @return array<int, array{label: string, description: string, url: string, icon: Heroicon, external?: bool}>
     */
    public function getShortcuts(): array
    {
        return [
            ['label' => 'Read enquiries', 'description' => 'Reply to new trip requests', 'url' => InquiryResource::getUrl(), 'icon' => Heroicon::OutlinedInbox],
            ['label' => 'Add a tour', 'description' => 'Create a new safari or climb', 'url' => TourResource::getUrl('create'), 'icon' => Heroicon::OutlinedPlusCircle],
            ['label' => 'Write a blog post', 'description' => 'Share news and travel tips', 'url' => BlogPostResource::getUrl('create'), 'icon' => Heroicon::OutlinedPencilSquare],
            ['label' => 'Edit homepage', 'description' => 'Texts, photos and sections', 'url' => ManageHomepage::getUrl(), 'icon' => Heroicon::OutlinedHome],
            ['label' => 'Upload photos', 'description' => 'Add images to the media library', 'url' => UploadMedia::getUrl(), 'icon' => Heroicon::OutlinedPhoto],
            ['label' => 'Check SEO', 'description' => 'Scores and what to fix', 'url' => SeoDashboard::getUrl(), 'icon' => Heroicon::OutlinedChartBar],
            ['label' => 'View website', 'description' => 'Open the live site', 'url' => route('home'), 'icon' => Heroicon::OutlinedGlobeAlt, 'external' => true],
        ];
    }

    public function getGreeting(): string
    {
        $hour = now()->hour;
        $period = $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening');

        return $period.', '.strtok((string) auth()->user()?->name, ' ');
    }
}
