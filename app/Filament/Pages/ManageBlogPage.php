<?php

namespace App\Filament\Pages;

use BackedEnum;
use Filament\Support\Icons\Heroicon;

class ManageBlogPage extends ManageListingPage
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedNewspaper;

    protected static string|\UnitEnum|null $navigationGroup = 'Website';

    protected static ?string $navigationLabel = 'Blog Page';

    protected static ?int $navigationSort = 5;

    protected static ?string $title = 'Blog Page';

    protected static function heroes(): array
    {
        return ['blog' => 'Blog'];
    }

    public static function defaults(): array
    {
        return [
            'blog_hero_eyebrow' => 'Field Notes From Tanzania',
            'blog_hero_heading' => 'The Tanzania Safari Journal',
            'blog_hero_text' => 'First-hand advice from the guides and safari planners who live and work here: when to catch the Great Migration\'s river crossings, what summit night on Kilimanjaro really feels like, which Serengeti and Ngorongoro lodges are worth the splurge, and how to pair the bush with Zanzibar\'s beaches. Honest insight to help you plan a safari that goes far beyond the brochure.',
            'blog_body_heading' => 'Planning Advice From Our Team in Tanzania',
            'blog_body' => '<p>The Tanzania Safari Journal is where our guides and safari planners share what they know: when to go, what to expect and how to make the most of every day in the bush. You will find month-by-month advice on the <strong>Great Migration</strong>, guides to climbing <strong>Kilimanjaro</strong>, introductions to the people of northern Tanzania and ideas for combining a safari with <strong>Zanzibar</strong>.</p><p>Have a question we have not answered yet? Send it to us and one of our specialists will reply personally.</p>',
            'blog_seo_title' => 'Tanzania Safari Blog: Migration, Kilimanjaro & Travel Tips',
            'blog_seo_description' => 'Expert Tanzania travel advice from local safari specialists: best time to visit, Great Migration timing, Kilimanjaro climbing tips, and Zanzibar guides.',
        ];
    }
}
