<?php

namespace App\Filament\Support;

use Filament\Forms\Components\Builder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\View;
use Filament\Support\Icons\Heroicon;

/**
 * Lays out a long content form as tabs, so editors find things by task instead of
 * scrolling: Details (names, settings, links), Content (texts, itinerary, FAQs),
 * Photos (media library fields) and SEO. The tab in use is kept in the address, so it
 * survives saving and reloading.
 */
class FormTabs
{
    /**
     * @param  array<int, Component|mixed>  $components
     * @return array<int, Component>
     */
    public static function make(array $components): array
    {
        $groups = ['details' => [], 'content' => [], 'photos' => [], 'seo' => []];

        foreach ($components as $component) {
            $groups[static::groupOf($component)][] = $component;
        }

        $tabs = [
            'details' => Tab::make('Details')->key('details')->icon(Heroicon::OutlinedInformationCircle),
            'content' => Tab::make('Content')->key('content')->icon(Heroicon::OutlinedDocumentText),
            'photos' => Tab::make('Photos')->key('photos')->icon(Heroicon::OutlinedPhoto),
            'seo' => Tab::make('SEO')->key('seo-tab')->icon(Heroicon::OutlinedMagnifyingGlass),
        ];

        $filled = [];

        foreach ($tabs as $group => $tab) {
            if ($groups[$group]) {
                $filled[] = $tab->schema($groups[$group]);
            }
        }

        return [
            Tabs::make('Sections')
                ->key('sections')
                ->tabs($filled)
                ->persistTabInQueryString()
                ->columnSpanFull(),
        ];
    }

    protected static function groupOf(mixed $component): string
    {
        return match (true) {
            $component instanceof View && $component->getView() === 'filament.forms.media-field' => 'photos',
            $component instanceof Section && $component->getKey(isAbsolute: false) === 'seo' => 'seo',
            $component instanceof RichEditor, $component instanceof Repeater, $component instanceof Builder,
            $component instanceof TagsInput, $component instanceof Textarea => 'content',
            default => 'details',
        };
    }
}
