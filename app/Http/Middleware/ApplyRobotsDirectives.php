<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ApplyRobotsDirectives
{
    /** @var list<string> */
    public const FILTER_QUERY_KEYS = ['q', 'category', 'destination', 'duration', 'budget', 'sort', 'scope'];

    public static function hasActiveFilterQuery(Request $request): bool
    {
        foreach (self::FILTER_QUERY_KEYS as $key) {
            if (filled($request->query($key))) {
                return true;
            }
        }

        return false;
    }

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($request->is('admin', 'admin/*')) {
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        } elseif ($response->getStatusCode() >= 400) {
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        } elseif ($response->isSuccessful() && str_starts_with($response->headers->get('Content-Type', ''), 'text/html')) {
            $directive = self::hasActiveFilterQuery($request) ? 'noindex, follow' : 'index, follow';
            $response->headers->set('X-Robots-Tag', $directive);
        }

        return $response;
    }
}
