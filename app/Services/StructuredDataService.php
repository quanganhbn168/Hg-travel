<?php

namespace App\Services;

use App\Data\SiteSettingsData;
use App\Models\Destination;
use App\Models\Page;
use App\Models\Post;
use App\Support\TourContent;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class StructuredDataService
{
    public function encode(array $schema): string
    {
        return json_encode(
            $schema,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_PRETTY_PRINT,
        ) ?: '{}';
    }

    public function organizationNode(SiteSettingsData $settings, ?string $logoUrl = null): array
    {
        $siteUrl = rtrim(url('/'), '/');
        $siteName = $settings->company_name ?: $settings->site_name ?: config('app.name', 'Du lịch');
        $socialLinks = collect([
            $settings->facebook_url,
            $settings->instagram_url,
            $settings->youtube_url,
            $settings->zalo_url,
            $settings->messenger_url,
            $settings->whatsapp_url,
        ])->filter(fn (?string $url): bool => filter_var($url, FILTER_VALIDATE_URL) !== false)->values()->all();

        $resolvedLogo = $this->absoluteAssetUrl($logoUrl ?: $settings->logo_url ?: 'images/logo-hgtrip.png');
        $resolvedShare = $this->absoluteAssetUrl($settings->image_share_url ?: 'images/image_share.png') ?: $resolvedLogo;

        return array_filter([
            '@type' => 'TravelAgency',
            '@id' => $siteUrl.'#organization',
            'name' => $siteName,
            'url' => $siteUrl,
            'logo' => $resolvedLogo ? [
                '@type' => 'ImageObject',
                'url' => $resolvedLogo,
            ] : null,
            'image' => $resolvedShare,
            'telephone' => $settings->contact_phone,
            'email' => $settings->contact_email,
            'address' => $settings->office_address ? [
                '@type' => 'PostalAddress',
                'streetAddress' => $settings->office_address,
                'addressCountry' => 'VN',
            ] : null,
            'sameAs' => $socialLinks ?: null,
        ], fn (mixed $value): bool => $value !== null && $value !== '' && $value !== []);
    }

    public function websiteNode(SiteSettingsData $settings): array
    {
        $siteUrl = rtrim(url('/'), '/');
        $siteName = $settings->company_name ?: $settings->site_name ?: config('app.name', 'Du lịch');
        $brandName = $settings->site_name ?: $siteName;
        $alternateNames = collect([$settings->company_name, $siteName, Str::upper($brandName), str_replace(' ', '', $brandName)])
            ->filter(fn (?string $name): bool => filled($name) && $name !== $brandName)
            ->unique()->values()->all();

        return [
            '@type' => 'WebSite',
            '@id' => $siteUrl.'#website',
            'url' => $siteUrl.'/',
            'name' => $brandName,
            ...($alternateNames ? ['alternateName' => $alternateNames] : []),
            'inLanguage' => str_replace('_', '-', app()->getLocale()),
            'publisher' => ['@id' => $siteUrl.'#organization'],
            'potentialAction' => [
                '@type' => 'SearchAction',
                'target' => $siteUrl.'/tours?q={search_term_string}',
                'query-input' => 'required name=search_term_string',
            ],
        ];
    }

    public function home(SiteSettingsData $settings, ?string $logoUrl = null): array
    {
        $siteUrl = rtrim(url('/'), '/');
        $siteName = $settings->company_name ?: $settings->site_name ?: config('app.name', 'Du lịch');

        return [
            '@context' => 'https://schema.org',
            '@graph' => [
                $this->organizationNode($settings, $logoUrl),
                $this->websiteNode($settings),
                [
                    '@type' => 'WebPage',
                    '@id' => $siteUrl.'/#webpage',
                    'url' => $siteUrl.'/',
                    'name' => $settings->seo_title ?: $siteName,
                    'description' => TourContent::plainText($settings->seo_description),
                    'isPartOf' => ['@id' => $siteUrl.'#website'],
                    'about' => ['@id' => $siteUrl.'#organization'],
                ],
            ],
        ];
    }

    public function tourListing(array $page, LengthAwarePaginator $tours, ?array $activeCategory = null): array
    {
        $siteUrl = rtrim(url('/'), '/');
        $canonical = url()->current();
        $breadcrumbItems = [
            ['name' => 'Trang chủ', 'url' => url('/')],
            ['name' => 'Tour du lịch', 'url' => url('/tours')],
        ];

        if ($activeCategory) {
            $breadcrumbItems[] = [
                'name' => $activeCategory['name'],
                'url' => url('/tours/danh-muc/'.$activeCategory['slug']),
            ];
        }

        $itemListId = $canonical.'#tour-list';

        return [
            '@context' => 'https://schema.org',
            '@graph' => [
                [
                    '@type' => 'CollectionPage',
                    '@id' => $canonical.'#webpage',
                    'name' => $page['title'],
                    'description' => TourContent::plainText($page['description']),
                    'url' => $canonical,
                    'isPartOf' => ['@id' => $siteUrl.'#website'],
                    'breadcrumb' => ['@id' => $canonical.'#breadcrumb'],
                    'mainEntity' => ['@id' => $itemListId],
                ],
                $this->breadcrumb($breadcrumbItems, $canonical.'#breadcrumb'),
                [
                    '@type' => 'ItemList',
                    '@id' => $itemListId,
                    'name' => $page['title'],
                    'numberOfItems' => $tours->total(),
                    'itemListElement' => collect($tours->items())->values()->map(fn (array $tour, int $index): array => [
                        '@type' => 'ListItem',
                        'position' => ($tours->firstItem() ?: 1) + $index,
                        'name' => $tour['name'],
                        'url' => url('/tours/'.$tour['slug']),
                    ])->all(),
                ],
            ],
        ];
    }

    public function tourDetail(array $tour, string $siteName): array
    {
        $siteUrl = rtrim(url('/'), '/');
        $canonical = url('/tours/'.$tour['slug']);
        $breadcrumbItems = [
            ['name' => 'Trang chủ', 'url' => url('/')],
            ['name' => 'Tour du lịch', 'url' => url('/tours')],
        ];

        if ($tour['category'] && $tour['category_slug']) {
            $breadcrumbItems[] = [
                'name' => $tour['category'],
                'url' => url('/tours/danh-muc/'.$tour['category_slug']),
            ];
        }

        $breadcrumbItems[] = [
            'name' => $tour['name'],
            'url' => $canonical,
        ];

        $effectivePrice = (float) ($tour['effective_price'] ?? $tour['sale_price'] ?? $tour['price'] ?? 0);
        $validFrom = null;
        if (! empty($tour['schedules'][0]['departure_date_value'])) {
            $validFrom = $tour['schedules'][0]['departure_date_value'];
        }

        $offer = $effectivePrice > 0 ? array_filter([
            '@type' => 'Offer',
            'url' => $canonical,
            'priceCurrency' => $tour['currency'] ?: 'VND',
            'price' => $effectivePrice,
            'availability' => $tour['booking_open'] ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
            'seller' => [
                '@type' => 'TravelAgency',
                '@id' => $siteUrl.'#organization',
                'name' => $siteName,
            ],
            'validFrom' => $validFrom,
        ], fn (mixed $value): bool => $value !== null && $value !== '') : null;

        $reviews = collect($tour['reviews'] ?? [])
            ->take(5)
            ->map(fn (array $review): array => array_filter([
                '@type' => 'Review',
                'author' => [
                    '@type' => 'Person',
                    'name' => $review['name'] ?: 'Khách hàng',
                ],
                'reviewRating' => [
                    '@type' => 'Rating',
                    'ratingValue' => (int) ($review['rating'] ?? 5),
                    'bestRating' => 5,
                    'worstRating' => 1,
                ],
                'name' => filled($review['title'] ?? null) ? TourContent::plainText((string) $review['title']) : null,
                'reviewBody' => TourContent::plainText((string) ($review['content'] ?? '')),
            ], fn (mixed $value): bool => $value !== null && $value !== ''))
            ->values()
            ->all();

        $durationDays = max(1, (int) ($tour['duration_days'] ?? 1));
        $descriptionText = TourContent::plainText($tour['description'] ?: $tour['summary'], 300);

        $images = collect($tour['gallery'] ?? [])->pluck('url')->filter()->values()->all();
        if ($images === []) {
            $fallbackImg = $this->absoluteAssetUrl($tour['banner_image_url'] ?? 'images/image_share.png');
            if ($fallbackImg) {
                $images = [$fallbackImg];
            }
        }

        $trip = array_filter([
            '@type' => 'TouristTrip',
            '@id' => $canonical.'#tour',
            'name' => $tour['name'],
            'identifier' => $tour['code'] ?: null,
            'description' => $descriptionText,
            'duration' => 'P'.$durationDays.'D',
            'url' => $canonical,
            'image' => $images,
            'touristDestination' => filled($tour['destination'] ?? null) ? array_filter([
                '@type' => 'Place',
                'name' => $tour['destination'],
                'url' => $tour['destination_landing_url'] ?? null,
            ], fn (mixed $value): bool => $value !== null && $value !== '') : null,
            'provider' => [
                '@type' => 'TravelAgency',
                '@id' => $siteUrl.'#organization',
                'name' => $siteName,
                'url' => url('/'),
            ],
            'offers' => $offer,
            'itinerary' => $this->itinerary($tour['itineraries'] ?? []),
            'aggregateRating' => ($tour['review_count'] ?? 0) > 0 ? [
                '@type' => 'AggregateRating',
                'ratingValue' => $tour['average_rating'],
                'bestRating' => 5,
                'worstRating' => 1,
                'ratingCount' => $tour['review_count'],
            ] : null,
            'review' => $reviews ?: null,
        ], fn (mixed $value): bool => $value !== null && $value !== '' && $value !== []);

        return [
            '@context' => 'https://schema.org',
            '@graph' => [
                [
                    '@type' => 'WebPage',
                    '@id' => $canonical.'#webpage',
                    'name' => $tour['seo_title'] ?: $tour['name'],
                    'description' => TourContent::plainText($tour['seo_description'] ?: $tour['summary'] ?: $descriptionText, 200),
                    'url' => $canonical,
                    'isPartOf' => ['@id' => $siteUrl.'#website'],
                    'mainEntity' => ['@id' => $canonical.'#tour'],
                    'breadcrumb' => ['@id' => $canonical.'#breadcrumb'],
                ],
                $this->breadcrumb($breadcrumbItems, $canonical.'#breadcrumb'),
                $trip,
            ],
        ];
    }

    public function destinationLanding(Destination $destination, array $page, LengthAwarePaginator $tours, array $breadcrumb): array
    {
        $siteUrl = rtrim(url('/'), '/');
        $canonical = route('destinations.show', ['destination' => $destination->slug]);
        $breadcrumbItems = [
            ['name' => 'Trang chủ', 'url' => url('/')],
            ...$breadcrumb,
        ];
        $image = $this->absoluteAssetUrl($destination->cover_image);
        $place = array_filter([
            '@type' => 'TouristDestination',
            '@id' => $canonical.'#destination',
            'name' => $destination->name,
            'description' => TourContent::plainText($page['description']),
            'url' => $canonical,
            'image' => $image,
        ], fn (mixed $value): bool => $value !== null && $value !== '' && $value !== []);

        return [
            '@context' => 'https://schema.org',
            '@graph' => [
                [
                    '@type' => 'CollectionPage',
                    '@id' => $canonical.'#webpage',
                    'name' => $page['title'],
                    'description' => TourContent::plainText($page['description']),
                    'url' => $canonical,
                    'isPartOf' => ['@id' => $siteUrl.'#website'],
                    'about' => ['@id' => $canonical.'#destination'],
                    'breadcrumb' => ['@id' => $canonical.'#breadcrumb'],
                    'mainEntity' => ['@id' => $canonical.'#tour-list'],
                ],
                $this->breadcrumb($breadcrumbItems, $canonical.'#breadcrumb'),
                $place,
                [
                    '@type' => 'ItemList',
                    '@id' => $canonical.'#tour-list',
                    'name' => 'Tour tại '.$destination->name,
                    'numberOfItems' => $tours->total(),
                    'itemListElement' => collect($tours->items())->values()->map(fn (array $tour, int $index): array => [
                        '@type' => 'ListItem',
                        'position' => ($tours->firstItem() ?: 1) + $index,
                        'name' => $tour['name'],
                        'url' => route('tours.show', ['tour' => $tour['slug']]),
                    ])->all(),
                ],
            ],
        ];
    }

    public function blogListing(string $title, string $description, LengthAwarePaginator $posts): array
    {
        $siteUrl = rtrim(url('/'), '/');
        $canonical = route('posts.index');

        return [
            '@context' => 'https://schema.org',
            '@graph' => [
                [
                    '@type' => 'CollectionPage',
                    '@id' => $canonical.'#webpage',
                    'name' => $title,
                    'description' => TourContent::plainText($description),
                    'url' => $canonical,
                    'isPartOf' => ['@id' => $siteUrl.'#website'],
                    'breadcrumb' => ['@id' => $canonical.'#breadcrumb'],
                    'mainEntity' => ['@id' => $canonical.'#post-list'],
                ],
                $this->breadcrumb([
                    ['name' => 'Trang chủ', 'url' => url('/')],
                    ['name' => 'Cẩm nang du lịch', 'url' => $canonical],
                ], $canonical.'#breadcrumb'),
                [
                    '@type' => 'ItemList',
                    '@id' => $canonical.'#post-list',
                    'name' => $title,
                    'numberOfItems' => $posts->total(),
                    'itemListElement' => collect($posts->items())->values()->map(fn (Post $post, int $index): array => [
                        '@type' => 'ListItem',
                        'position' => ($posts->firstItem() ?: 1) + $index,
                        'name' => $post->name,
                        'url' => route('posts.show', $post),
                    ])->all(),
                ],
            ],
        ];
    }

    /** @param  list<array<string, mixed>>  $faqEntities */
    public function blogPost(
        Post $post,
        SiteSettingsData $settings,
        ?string $coverUrl = null,
        array $faqEntities = [],
        ?string $resolvedDescription = null,
    ): array {
        $siteUrl = rtrim(url('/'), '/');
        $canonical = route('posts.show', $post);
        $siteName = $settings->company_name ?: $settings->site_name ?: config('app.name', 'HG Trip');
        $description = TourContent::plainText($resolvedDescription ?: $post->seo_description ?: $post->summary, 200);
        $publishedAt = $post->published_at ?? $post->created_at ?? Carbon::now();
        $modifiedAt = $post->updated_at ?? $publishedAt;
        $resolvedImage = $this->absoluteAssetUrl($coverUrl ?: $settings->image_share_url ?: 'images/image_share.png');

        $graph = [
            [
                '@type' => 'WebPage',
                '@id' => $canonical.'#webpage',
                'name' => $post->seo_title ?: $post->name,
                'description' => $description,
                'url' => $canonical,
                'isPartOf' => ['@id' => $siteUrl.'#website'],
                'breadcrumb' => ['@id' => $canonical.'#breadcrumb'],
                'mainEntity' => ['@id' => $canonical.'#article'],
            ],
            $this->breadcrumb([
                ['name' => 'Trang chủ', 'url' => url('/')],
                ['name' => 'Cẩm nang du lịch', 'url' => route('posts.index')],
                ['name' => $post->name, 'url' => $canonical],
            ], $canonical.'#breadcrumb'),
            array_filter([
                '@type' => 'BlogPosting',
                '@id' => $canonical.'#article',
                'headline' => $post->name,
                'description' => $description,
                'image' => $resolvedImage,
                'datePublished' => $publishedAt->toIso8601String(),
                'dateModified' => $modifiedAt->toIso8601String(),
                'author' => $post->author ? [
                    '@type' => 'Person',
                    'name' => $post->author->name,
                ] : [
                    '@type' => 'Organization',
                    '@id' => $siteUrl.'#organization',
                    'name' => $siteName,
                ],
                'publisher' => [
                    '@type' => 'Organization',
                    '@id' => $siteUrl.'#organization',
                    'name' => $siteName,
                ],
                'mainEntityOfPage' => ['@id' => $canonical.'#webpage'],
                'inLanguage' => str_replace('_', '-', app()->getLocale()),
            ], fn (mixed $value): bool => $value !== null && $value !== ''),
        ];

        if ($faqEntities !== []) {
            $graph[] = [
                '@type' => 'FAQPage',
                '@id' => $canonical.'#faq',
                'mainEntity' => $faqEntities,
            ];
        }

        return [
            '@context' => 'https://schema.org',
            '@graph' => $graph,
        ];
    }

    /** @param  list<array<string, mixed>>  $services */
    public function serviceListing(array $services, string $title, string $description): array
    {
        $siteUrl = rtrim(url('/'), '/');
        $canonical = route('services.index');

        return [
            '@context' => 'https://schema.org',
            '@graph' => [
                [
                    '@type' => 'CollectionPage',
                    '@id' => $canonical.'#webpage',
                    'name' => $title,
                    'description' => TourContent::plainText($description),
                    'url' => $canonical,
                    'isPartOf' => ['@id' => $siteUrl.'#website'],
                    'breadcrumb' => ['@id' => $canonical.'#breadcrumb'],
                    'mainEntity' => ['@id' => $canonical.'#service-list'],
                ],
                $this->breadcrumb([
                    ['name' => 'Trang chủ', 'url' => url('/')],
                    ['name' => 'Dịch vụ', 'url' => $canonical],
                ], $canonical.'#breadcrumb'),
                [
                    '@type' => 'ItemList',
                    '@id' => $canonical.'#service-list',
                    'name' => $title,
                    'numberOfItems' => count($services),
                    'itemListElement' => collect($services)->values()->map(fn (array $service, int $index): array => [
                        '@type' => 'ListItem',
                        'position' => $index + 1,
                        'name' => $service['title'],
                        'url' => route('services.show', ['service' => $service['slug']]),
                    ])->all(),
                ],
            ],
        ];
    }

    /** @param  list<array<string, mixed>>  $services */
    public function serviceCategory(array $category, array $services): array
    {
        $siteUrl = rtrim(url('/'), '/');
        $canonical = route('services.category', ['category' => $category['slug']]);

        return [
            '@context' => 'https://schema.org',
            '@graph' => [
                [
                    '@type' => 'CollectionPage',
                    '@id' => $canonical.'#webpage',
                    'name' => $category['label'],
                    'description' => TourContent::plainText($category['description']),
                    'url' => $canonical,
                    'isPartOf' => ['@id' => $siteUrl.'#website'],
                    'breadcrumb' => ['@id' => $canonical.'#breadcrumb'],
                    'mainEntity' => ['@id' => $canonical.'#service-list'],
                ],
                $this->breadcrumb([
                    ['name' => 'Trang chủ', 'url' => url('/')],
                    ['name' => 'Dịch vụ', 'url' => route('services.index')],
                    ['name' => $category['label'], 'url' => $canonical],
                ], $canonical.'#breadcrumb'),
                [
                    '@type' => 'ItemList',
                    '@id' => $canonical.'#service-list',
                    'name' => $category['label'],
                    'numberOfItems' => count($services),
                    'itemListElement' => collect($services)->values()->map(fn (array $service, int $index): array => [
                        '@type' => 'ListItem',
                        'position' => $index + 1,
                        'name' => $service['title'],
                        'url' => route('services.show', ['service' => $service['slug']]),
                    ])->all(),
                ],
            ],
        ];
    }

    public function serviceDetail(array $service, array $category, SiteSettingsData $settings): array
    {
        $siteUrl = rtrim(url('/'), '/');
        $canonical = route('services.show', ['service' => $service['slug']]);
        $siteName = $settings->company_name ?: $settings->site_name ?: config('app.name', 'HG Trip');

        return [
            '@context' => 'https://schema.org',
            '@graph' => [
                [
                    '@type' => 'WebPage',
                    '@id' => $canonical.'#webpage',
                    'name' => $service['seo_title'] ?: $service['title'],
                    'description' => TourContent::plainText($service['seo_description'] ?: $service['intro'] ?: $service['description'], 200),
                    'url' => $canonical,
                    'isPartOf' => ['@id' => $siteUrl.'#website'],
                    'breadcrumb' => ['@id' => $canonical.'#breadcrumb'],
                    'mainEntity' => ['@id' => $canonical.'#service'],
                ],
                $this->breadcrumb([
                    ['name' => 'Trang chủ', 'url' => url('/')],
                    ['name' => 'Dịch vụ', 'url' => route('services.index')],
                    ['name' => $category['label'], 'url' => route('services.category', ['category' => $category['slug']])],
                    ['name' => $service['title'], 'url' => $canonical],
                ], $canonical.'#breadcrumb'),
                array_filter([
                    '@type' => 'Service',
                    '@id' => $canonical.'#service',
                    'name' => $service['title'],
                    'serviceType' => $category['label'],
                    'description' => TourContent::plainText($service['description'] ?: $service['intro'], 300),
                    'url' => $canonical,
                    'image' => $this->absoluteAssetUrl($service['cover_image'] ?: $settings->image_share_url ?: 'images/image_share.png'),
                    'provider' => [
                        '@type' => 'TravelAgency',
                        '@id' => $siteUrl.'#organization',
                        'name' => $siteName,
                        'url' => url('/'),
                    ],
                    'areaServed' => 'VN',
                ], fn (mixed $value): bool => $value !== null && $value !== ''),
            ],
        ];
    }

    public function aboutPage(string $title, string $description, SiteSettingsData $settings, ?string $logoUrl = null): array
    {
        $siteUrl = rtrim(url('/'), '/');
        $canonical = route('about');

        return [
            '@context' => 'https://schema.org',
            '@graph' => [
                $this->organizationNode($settings, $logoUrl),
                [
                    '@type' => 'AboutPage',
                    '@id' => $canonical.'#webpage',
                    'name' => $title,
                    'description' => TourContent::plainText($description),
                    'url' => $canonical,
                    'isPartOf' => ['@id' => $siteUrl.'#website'],
                    'about' => ['@id' => $siteUrl.'#organization'],
                    'breadcrumb' => ['@id' => $canonical.'#breadcrumb'],
                ],
                $this->breadcrumb([
                    ['name' => 'Trang chủ', 'url' => url('/')],
                    ['name' => 'Giới thiệu', 'url' => $canonical],
                ], $canonical.'#breadcrumb'),
            ],
        ];
    }

    public function contactPage(string $title, string $description, SiteSettingsData $settings, ?string $logoUrl = null): array
    {
        $siteUrl = rtrim(url('/'), '/');
        $canonical = route('contact');

        return [
            '@context' => 'https://schema.org',
            '@graph' => [
                $this->organizationNode($settings, $logoUrl),
                [
                    '@type' => 'ContactPage',
                    '@id' => $canonical.'#webpage',
                    'name' => $title,
                    'description' => TourContent::plainText($description),
                    'url' => $canonical,
                    'isPartOf' => ['@id' => $siteUrl.'#website'],
                    'about' => ['@id' => $siteUrl.'#organization'],
                    'breadcrumb' => ['@id' => $canonical.'#breadcrumb'],
                ],
                $this->breadcrumb([
                    ['name' => 'Trang chủ', 'url' => url('/')],
                    ['name' => 'Liên hệ', 'url' => $canonical],
                ], $canonical.'#breadcrumb'),
            ],
        ];
    }

    public function staticPage(Page $page): array
    {
        $siteUrl = rtrim(url('/'), '/');
        $canonical = route('pages.show', $page);

        return [
            '@context' => 'https://schema.org',
            '@graph' => [
                [
                    '@type' => 'WebPage',
                    '@id' => $canonical.'#webpage',
                    'name' => $page->seo_title ?: $page->name,
                    'description' => TourContent::plainText($page->seo_description ?: $page->sub_title ?: $page->content, 200),
                    'url' => $canonical,
                    'isPartOf' => ['@id' => $siteUrl.'#website'],
                    'breadcrumb' => ['@id' => $canonical.'#breadcrumb'],
                ],
                $this->breadcrumb([
                    ['name' => 'Trang chủ', 'url' => url('/')],
                    ['name' => $page->name, 'url' => $canonical],
                ], $canonical.'#breadcrumb'),
            ],
        ];
    }

    public function bookingPage(string $title, string $description): array
    {
        $siteUrl = rtrim(url('/'), '/');
        $canonical = route('booking.create');

        return [
            '@context' => 'https://schema.org',
            '@graph' => [
                [
                    '@type' => 'WebPage',
                    '@id' => $canonical.'#webpage',
                    'name' => $title,
                    'description' => TourContent::plainText($description),
                    'url' => $canonical,
                    'isPartOf' => ['@id' => $siteUrl.'#website'],
                    'breadcrumb' => ['@id' => $canonical.'#breadcrumb'],
                ],
                $this->breadcrumb([
                    ['name' => 'Trang chủ', 'url' => url('/')],
                    ['name' => 'Đặt tour', 'url' => $canonical],
                ], $canonical.'#breadcrumb'),
            ],
        ];
    }

    private function breadcrumb(array $items, string $id): array
    {
        return [
            '@type' => 'BreadcrumbList',
            '@id' => $id,
            'itemListElement' => collect($items)->values()->map(fn (array $item, int $index): array => [
                '@type' => 'ListItem',
                'position' => $index + 1,
                'name' => $item['name'],
                'item' => $item['url'],
            ])->all(),
        ];
    }

    private function itinerary(array $items): ?array
    {
        if ($items === []) {
            return null;
        }

        return [
            '@type' => 'ItemList',
            'itemListElement' => collect($items)->values()->map(fn (array $item, int $index): array => array_filter([
                '@type' => 'ListItem',
                'position' => $index + 1,
                'name' => 'Ngày '.$item['day_number'].' · '.TourContent::plainText((string) $item['title']),
                'description' => TourContent::plainText((string) ($item['description'] ?? '')),
            ], fn (mixed $value): bool => $value !== null && $value !== ''))->all(),
        ];
    }

    private function absoluteAssetUrl(?string $path): ?string
    {
        if (blank($path)) {
            return null;
        }

        $resolved = app(MediaReferenceService::class)->url($path);

        if (! $resolved) {
            return null;
        }

        if (Str::startsWith($resolved, ['http://', 'https://'])) {
            return $resolved;
        }

        return url($resolved);
    }
}
