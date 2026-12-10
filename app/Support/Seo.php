<?php

namespace App\Support;

use App\Models\Accommodation;
use App\Models\BlogPost;
use App\Models\Destination;
use App\Models\Setting;
use App\Models\Tour;
use App\Support\Seo\Language;
use App\Support\Seo\Text;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class Seo
{
    /**
     * Alt text for a photo of a page's subject: the photo's own description, prefixed with
     * the subject's name when the description does not mention it ("Central Serengeti –
     * Lions resting on a kopje"), so the image is described in context.
     */
    public static function altText(?Media $media, string $fallback): string
    {
        $alt = trim((string) $media?->getCustomProperty('alt_text'));

        if ($alt === '') {
            return $fallback;
        }

        return Text::containsAllWords($alt, Text::contentWords($fallback, Language::for(app()->getLocale())))
            ? $alt
            : "{$fallback} – {$alt}";
    }

    public static function organization(): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'TravelAgency',
            'name' => config('app.name'),
            'url' => url('/'),
            'telephone' => ContactNumbers::primary()['number'] ?? null,
            'contactPoint' => array_map(fn (array $number) => array_filter([
                '@type' => 'ContactPoint',
                'telephone' => '+'.preg_replace('/\D/', '', $number['number']),
                'contactType' => 'reservations',
                'areaServed' => $number['flag'] === 'us' ? 'US' : null,
                'name' => $number['name'] ? $number['name'].', '.$number['role'] : $number['country'].' office',
            ]), ContactNumbers::all()),
            'email' => Setting::get('contact_email'),
            'address' => [
                '@type' => 'PostalAddress',
                'addressLocality' => 'Arusha',
                'addressCountry' => 'TZ',
            ],
            'sameAs' => array_values(array_column(SocialLinks::all(), 'url')),
        ];
    }

    /**
     * @param  array<int, array{name: string, url: string}>  $items
     */
    public static function breadcrumbs(array $items): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => collect($items)->values()->map(fn (array $item, int $index) => [
                '@type' => 'ListItem',
                'position' => $index + 1,
                'name' => $item['name'],
                'item' => $item['url'],
            ])->all(),
        ];
    }

    public static function touristDestination(Destination $destination, ?string $image = null): array
    {
        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'TouristDestination',
            'name' => $destination->name,
            'description' => $destination->seoDescription(),
            'url' => $destination->seoCanonicalUrl(),
            'image' => $image,
            'containedInPlace' => $destination->country ? ['@type' => 'Country', 'name' => $destination->country] : null,
        ]);
    }

    public static function lodgingBusiness(Accommodation $accommodation): array
    {
        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'LodgingBusiness',
            'name' => $accommodation->name,
            'description' => $accommodation->seoDescription(),
            'url' => $accommodation->seoCanonicalUrl(),
            'image' => $accommodation->getMedia('gallery')->map(fn ($media) => $media->getUrl('hero'))->values()->all() ?: null,
            'starRating' => $accommodation->star_rating ? ['@type' => 'Rating', 'ratingValue' => $accommodation->star_rating] : null,
            'address' => $accommodation->destination ? [
                '@type' => 'PostalAddress',
                'addressRegion' => $accommodation->destination->name,
                'addressCountry' => 'TZ',
            ] : null,
            'amenityFeature' => collect($accommodation->amenities ?? [])->map(fn (string $amenity) => [
                '@type' => 'LocationFeatureSpecification',
                'name' => $amenity,
                'value' => true,
            ])->values()->all() ?: null,
        ]);
    }

    /**
     * @param  array<int, array{question: string, answer: string}>|null  $faqs
     */
    public static function faqPage(?array $faqs): ?array
    {
        if (! $faqs) {
            return null;
        }

        return [
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => collect($faqs)->map(fn (array $faq) => [
                '@type' => 'Question',
                'name' => $faq['question'],
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $faq['answer']],
            ])->values()->all(),
        ];
    }

    public static function touristTrip(Tour $tour): array
    {
        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'TouristTrip',
            'name' => $tour->name,
            'description' => strip_tags((string) $tour->overview),
            'touristType' => $tour->categories->pluck('name')->implode(', ') ?: null,
            'itinerary' => $tour->destinations->isNotEmpty() ? [
                '@type' => 'ItemList',
                'itemListElement' => $tour->destinations->values()->map(fn ($destination, $index) => [
                    '@type' => 'ListItem',
                    'position' => $index + 1,
                    'name' => $destination->name,
                ])->all(),
            ] : null,
            'offers' => $tour->price_from ? [
                '@type' => 'Offer',
                'price' => (string) $tour->price_from,
                'priceCurrency' => $tour->currency,
            ] : null,
        ]);
    }

    public static function article(BlogPost $post): array
    {
        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Article',
            'headline' => $post->title,
            'description' => $post->excerpt,
            'image' => $post->getFirstMediaUrl('featured_image', 'card') ?: null,
            'inLanguage' => app()->getLocale(),
            'mainEntityOfPage' => $post->seoCanonicalUrl(),
            'datePublished' => optional($post->published_at)->toIso8601String(),
            'dateModified' => $post->updated_at->toIso8601String(),
            'author' => [
                '@type' => 'Organization',
                'name' => $post->author_name ?: config('app.name'),
            ],
            'publisher' => array_filter([
                '@type' => 'Organization',
                'name' => config('app.name'),
                'logo' => ($logo = Setting::logoUrl()) ? ['@type' => 'ImageObject', 'url' => $logo] : null,
            ]),
        ]);
    }
}
