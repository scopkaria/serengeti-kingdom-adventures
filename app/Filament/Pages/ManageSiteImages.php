<?php

namespace App\Filament\Pages;

use App\Filament\Support\MediaField;
use App\Models\Setting;
use App\Support\SiteImages;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * Every photo and video on the site that is not part of a tour, destination, lodge, post
 * or page, grouped by page. Each one is chosen from the media library and changes on the
 * site straight away.
 */
class ManageSiteImages extends Page
{
    protected string $view = 'filament.pages.manage-site-images';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquares2x2;

    protected static string|\UnitEnum|null $navigationGroup = 'Media';

    protected static ?string $navigationLabel = 'Site Images & Videos';

    protected static ?int $navigationSort = 3;

    protected static ?string $title = 'Site Images & Videos';

    public Setting $brandingSetting;

    public function mount(): void
    {
        $this->brandingSetting = Setting::branding();
    }

    public function getSubheading(): ?string
    {
        return 'The photos and videos of the homepage and other pages. Tours, destinations, lodges, posts and pages have their own photos on their edit screens.';
    }

    public function form(Schema $schema): Schema
    {
        $sections = [];

        foreach (SiteImages::sections() as $section => $slots) {
            $fields = [];

            foreach ($slots as $key => $slot) {
                $fields[] = MediaField::make(
                    $key,
                    $slot[1],
                    multiple: SiteImages::isMultiple($key),
                    heading: $slot[1].($slot[2] !== '' ? ' — '.$slot[2] : ''),
                    accept: SiteImages::isVideo($key) ? 'video' : 'image',
                )->columnSpan(SiteImages::isMultiple($key) ? 'full' : 1);
            }

            $sections[] = Section::make($section)
                ->collapsible()
                ->columns(2)
                ->components($fields);
        }

        return $schema->record($this->brandingSetting)->components($sections);
    }
}
