<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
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

        $viteOrigin = $this->viteDevOrigin();

        if ($viteOrigin !== null) {
            $directives['script-src'] .= ' '.$viteOrigin;
            $directives['style-src'] .= ' '.$viteOrigin;
            $directives['img-src'] .= ' '.$viteOrigin;
            $directives['media-src'] .= ' '.$viteOrigin;
            $directives['font-src'] .= ' '.$viteOrigin;
            $directives['connect-src'] .= ' '.$viteOrigin.' '.$this->websocketOrigin($viteOrigin);
        }

        if (app()->environment('local')) {
            $reverbOrigin = $this->reverbWebsocketOrigin();

            if ($reverbOrigin !== null) {
                $directives['connect-src'] .= ' '.$reverbOrigin;
            }
        }

        return implode('; ', array_map(
            static fn (string $directive, string $value): string => "{$directive} {$value}",
            array_keys($directives),
            $directives,
        ));
    }

    private function viteDevOrigin(): ?string
    {
        if (! app()->environment('local') || ! Vite::isRunningHot()) {
            return null;
        }

        $hotUrl = trim((string) file_get_contents(Vite::hotFile()));
        $parts = parse_url($hotUrl);

        if (! is_array($parts) || empty($parts['host']) || ! in_array($parts['scheme'] ?? null, ['http', 'https'], true)) {
            return null;
        }

        return $parts['scheme'].'://'.$parts['host'].(isset($parts['port']) ? ':'.$parts['port'] : '');
    }

    private function websocketOrigin(string $origin): string
    {
        if (str_starts_with($origin, 'https://')) {
            return 'wss://'.substr($origin, 8);
        }

        return 'ws://'.substr($origin, 7);
    }

    private function reverbWebsocketOrigin(): ?string
    {
        $options = config('reverb.apps.apps.0.options');
        $host = $options['host'] ?? null;

        if (! is_string($host) || $host === '') {
            return null;
        }

        $scheme = ($options['scheme'] ?? 'https') === 'https' ? 'wss' : 'ws';
        $port = $options['port'] ?? null;

        if (! is_numeric($port) || (string) $port === ($scheme === 'wss' ? '443' : '80')) {
            return "{$scheme}://{$host}";
        }

        return "{$scheme}://{$host}:{$port}";
    }
}
