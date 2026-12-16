<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Services\SiteSettingsService;
use App\Services\StructuredDataService;
use App\Services\TravelServiceCatalog;
use Illuminate\View\View;

class ServiceController extends Controller
{
    public function __construct(
        private readonly TravelServiceCatalog $serviceCatalog,
        private readonly StructuredDataService $structuredData,
        private readonly SiteSettingsService $siteSettings,
    ) {}

    public function index(): View
    {
        $services = $this->serviceCatalog->all();
        $settings = $this->siteSettings->general();
        $title = 'Dịch vụ du lịch | '.$settings->site_name;
        $description = 'Dịch vụ thiết kế hành trình, visa, vé máy bay, khách sạn, vận chuyển, hướng dẫn viên và sự kiện từ '.$settings->site_name.'.';

        return view('frontend.services.index', [
            'services' => $services,
            'categories' => $this->serviceCatalog->categories(),
            'structuredData' => $this->structuredData->encode($this->structuredData->serviceListing($services, $title, $description)),
        ]);
    }

    public function category(string $category): View
    {
        $categoryData = $this->serviceCatalog->category($category);

        abort_unless($categoryData, 404);

        $services = $this->serviceCatalog->byCategory($category);

        return view('frontend.services.category', [
            'category' => $categoryData,
            'categories' => $this->serviceCatalog->categories(),
            'services' => $services,
            'structuredData' => $this->structuredData->encode($this->structuredData->serviceCategory($categoryData, $services)),
        ]);
    }

    public function show(string $service): View
    {
        $serviceData = $this->serviceCatalog->find($service);

        abort_unless($serviceData, 404);

        $category = $this->serviceCatalog->category($serviceData['category_slug']);
        $settings = $this->siteSettings->general();

        return view('frontend.services.show', [
            'service' => $serviceData,
            'category' => $category,
            'relatedServices' => array_values(array_filter(
                $this->serviceCatalog->byCategory($serviceData['category_slug']),
                fn (array $related): bool => $related['slug'] !== $serviceData['slug'],
            )),
            'structuredData' => $this->structuredData->encode($this->structuredData->serviceDetail($serviceData, $category, $settings)),
        ]);
    }
}
