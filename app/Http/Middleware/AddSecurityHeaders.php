<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AddSecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'geolocation=(), microphone=(), camera=()');
        $response->headers->set('Content-Security-Policy', $this->contentSecurityPolicy());

        if ($request->isSecure() || app()->environment('production')) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }

    private function contentSecurityPolicy(): string
    {
        $directives = [
            'default-src' => "'self'",
            'base-uri' => "'self'",
            'form-action' => "'self'",
            'frame-ancestors' => "'none'",
            'object-src' => "'none'",
            'script-src' => "'self' 'unsafe-inline' https://cdn.jsdelivr.net https://code.jquery.com https://cdn.datatables.net",
            'style-src' => "'self' 'unsafe-inline' https://cdn.jsdelivr.net https://cdn.datatables.net https://fonts.bunny.net",
            'font-src' => "'self' data: https://fonts.bunny.net https://cdn.jsdelivr.net",
            'img-src' => "'self' data: blob: https:",
            'media-src' => "'self' blob: https:",
            'connect-src' => "'self' wss: https:",
        ];

        return implode('; ', array_map(
            static fn (string $directive, string $value): string => "{$directive} {$value}",
            array_keys($directives),
            $directives,
        ));
    }
}
