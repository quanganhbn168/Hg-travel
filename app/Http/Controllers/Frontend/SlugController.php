<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Slug;
use App\Models\Tour;
use App\Models\TourCategory;
use Illuminate\Http\RedirectResponse;

class SlugController extends Controller
{
    public function showByDomain(string $domain, string $slug): RedirectResponse
    {
        $slugModel = Slug::query()
            ->with('sluggable')
            ->where('slug', $slug)
            ->where('locale', app()->getLocale())
            ->firstOrFail();

        $sluggable = $slugModel->sluggable;

        abort_unless($sluggable, 404);

        if ($sluggable instanceof Tour) {
            abort_unless(in_array($domain, ['tour', 'tours'], true), 404);
            abort_unless(
                $sluggable->is_active
                && $sluggable->status === 'published'
                && ($sluggable->published_at === null || $sluggable->published_at->isPast()),
                404,
            );

            return redirect()->route('tours.show', $sluggable, 301);
        }

        if ($sluggable instanceof TourCategory) {
            abort_unless($domain === 'danh-muc-tour', 404);
            abort_unless($sluggable->is_active, 404);

            return redirect()->route('tours.category', $sluggable, 301);
        }

        abort(404);
    }
}
