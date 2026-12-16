<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Service;
use App\Services\AboutPageService;
use App\Services\SiteSettingsService;
use App\Services\StructuredDataService;
use Illuminate\View\View;

class AboutController extends Controller
{
    public function __invoke(
        AboutPageService $about,
        SiteSettingsService $siteSettings,
        StructuredDataService $structuredData,
    ): View {
        $page = $about->current();
        $settings = $siteSettings->general();
        $profileContent = $about->profileContent($page);
        $supportServiceIds = collect(data_get($profileContent, 'support.service_ids', []))
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->all();

        $title = $page->seo_title ?: $page->hero_title;
        $description = $page->seo_description ?: $page->hero_intro ?: 'Tìm hiểu câu chuyện, đội ngũ và cam kết dịch vụ của HG TRIP.';

        return view('frontend.about', [
            ...$about->presentationData($page, $settings),
            'about' => $page,
            'profileContent' => $profileContent,
            'siteSettings' => $settings,
            'impactStats' => $siteSettings->impactStats(),
            'supportServices' => Service::query()
                ->where('is_active', true)
                ->whereIn('id', $supportServiceIds)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(),
            'structuredData' => $structuredData->encode($structuredData->aboutPage($title, $description, $settings)),
        ]);
    }
}
