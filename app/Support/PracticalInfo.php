<?php

namespace App\Support;

use App\Models\Page;
use Illuminate\Support\Collection;

/**
 * The "Practical Info" section: a hub page and the guides under it, in menu order.
 * Each guide is an ordinary Page (editable in the admin); this class only fixes
 * which pages belong to the section, their order, icon and one-line summary.
 */
class PracticalInfo
{
    public const HUB = 'practical-information';

    /**
     * @return array<string, array{icon: string, summary: string}>
     */
    public static function topics(): array
    {
        return [
            'getting-around-vehicles-and-flights' => ['icon' => 'truck', 'summary' => __('Private 4x4 safari vehicles, scheduled flights to the parks and domestic flights between cities.')],
            'best-time-to-visit-and-weather' => ['icon' => 'sun', 'summary' => __('Seasons, rains, temperatures and where the Great Migration is, month by month.')],
            'visa-and-entry-requirements' => ['icon' => 'identification', 'summary' => __('Visas for Tanzania, Kenya and Uganda, our guidance before you travel, and passport requirements.')],
            'health-vaccinations-and-yellow-fever' => ['icon' => 'heart', 'summary' => __('Yellow fever rules, malaria, vaccinations and altitude on Kilimanjaro.')],
            'travel-insurance-and-flying-doctors' => ['icon' => 'shield-check', 'summary' => __('The cover you need, emergency evacuation and altitude cover for Kilimanjaro.')],
            'payments-and-booking' => ['icon' => 'credit-card', 'summary' => __('How to book, deposits, payment methods and cancellations.')],
            'money-and-tipping' => ['icon' => 'banknotes', 'summary' => __('Shillings and US dollars, cards, ATMs and gratuities on safari.')],
            'packing-and-luggage' => ['icon' => 'briefcase', 'summary' => __('What to pack, soft bags, the 15 kg flight limit, plugs and Wi-Fi.')],
            'safety-and-responsible-travel' => ['icon' => 'globe-alt', 'summary' => __('Staying safe, respecting wildlife and local cultures, and travelling responsibly.')],
            'premium-touches' => ['icon' => 'sparkles', 'summary' => __('Our lodging categories and the extras included on every Serengeti Kingdom Adventures tour.')],
            'frequently-asked-questions' => ['icon' => 'question-mark-circle', 'summary' => __('Answers to the questions our guests ask most.')],
            'terms-conditions' => ['icon' => 'document-text', 'summary' => __('The booking terms that apply to every trip.')],
            'contact-us' => ['icon' => 'phone', 'summary' => __('Talk to our team in Arusha, Tanzania.')],
        ];
    }

    /**
     * The published guides, in menu order.
     *
     * @return Collection<int, Page>
     */
    public static function pages(): Collection
    {
        $topics = static::topics();

        return Page::query()
            ->where('is_published', true)
            ->whereIn('slug', array_keys($topics))
            ->get()
            ->sortBy(fn (Page $page) => array_search($page->slug, array_keys($topics), true))
            ->values();
    }

    public static function includes(string $slug): bool
    {
        return array_key_exists($slug, static::topics());
    }
}
