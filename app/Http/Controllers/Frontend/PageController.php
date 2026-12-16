<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Services\StructuredDataService;
use Illuminate\View\View;

class PageController extends Controller
{
    public function show(Page $page, StructuredDataService $structuredData): View
    {
        abort_unless(
            $page->is_active && ($page->published_at === null || $page->published_at->isPast()),
            404,
        );

        return view('frontend.pages.show', [
            'page' => $page,
            'structuredData' => $structuredData->encode($structuredData->staticPage($page)),
        ]);
    }
}
