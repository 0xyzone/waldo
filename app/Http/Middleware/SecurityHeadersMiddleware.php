<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeadersMiddleware
{
    /**
     * Exact paths allowed to be indexed by search engines.
     *
     * @var list<string>
     */
    private const INDEXABLE_EXACT_PATHS = [
        '/',
        '/salary-calculator',
        '/api-docs',
        '/sitemap.xml',
        '/robots.txt',
    ];

    /**
     * Attach security headers across all responses and enforce `noindex` on private,
     * employee, admin panel, and internal utility routes.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $headers = $response->headers;
        $headers->set('X-Content-Type-Options', 'nosniff');
        $headers->set('X-Frame-Options', 'SAMEORIGIN');
        $headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $headers->set('Permissions-Policy', 'camera=(self), microphone=(self), geolocation=()');
        $headers->set('Cross-Origin-Opener-Policy', 'same-origin-allow-popups');
        $headers->set(
            'Content-Security-Policy',
            "frame-ancestors 'self'; object-src 'none'; base-uri 'self'; form-action 'self';"
        );

        if ($request->isSecure()) {
            $headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        $path = '/'.ltrim($request->getPathInfo(), '/');
        if (! in_array($path, self::INDEXABLE_EXACT_PATHS, true)) {
            $headers->set('X-Robots-Tag', 'noindex, nofollow, noarchive');
        }

        return $response;
    }
}
