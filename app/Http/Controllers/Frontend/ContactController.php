<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\ContactSubmission;
use App\Services\SiteSettingsService;
use App\Services\StructuredDataService;
use App\Services\TravelServiceCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ContactController extends Controller
{
    public function create(
        TravelServiceCatalog $serviceCatalog,
        StructuredDataService $structuredData,
        SiteSettingsService $siteSettings,
    ): View {
        $settings = $siteSettings->general();
        $title = 'Liên hệ | '.$settings->site_name;
        $description = 'Liên hệ '.$settings->site_name.' để được tư vấn tour, visa, vé máy bay và khách sạn.';

        return view('frontend.contact', [
            'contactSubjects' => collect(['Tư vấn tour'])
                ->merge($serviceCatalog->contactSubjects())
                ->unique()
                ->values()
                ->all(),
            'structuredData' => $structuredData->encode($structuredData->contactPage($title, $description, $settings)),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        if (filled($request->input('website_url'))) {
            return to_route('contact')->with('success', 'HG đã nhận được lời nhắn. Đội ngũ tư vấn sẽ phản hồi sớm nhất.');
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'subject' => ['nullable', 'string', 'max:255'],
            'message' => ['required', 'string', 'max:3000'],
        ]);

        ContactSubmission::create($data + ['status' => 'new']);

        return to_route('contact')->with('success', 'HG đã nhận được lời nhắn. Đội ngũ tư vấn sẽ phản hồi sớm nhất.');
    }
}
