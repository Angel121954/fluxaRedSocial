<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Vite;

uses(RefreshDatabase::class);

describe('Cabeceras de seguridad', function () {
    it('incluye las cabeceras base y una política CSP restrictiva', function () {
        $response = $this->get('/')->assertOk();

        $response->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Permissions-Policy', 'geolocation=(), microphone=(), camera=()')
            ->assertHeaderMissing('X-XSS-Protection');

        $csp = (string) $response->headers->get('Content-Security-Policy');

        expect($csp)
            ->toContain("default-src 'self'")
            ->toContain("frame-ancestors 'none'")
            ->toContain("object-src 'none'")
            ->toContain("base-uri 'self'")
            ->toContain("form-action 'self'");
    });

    it('permite el origen de Vite en desarrollo local cuando está corriendo', function () {
        $hotFile = storage_path('framework/testing/hot');
        @mkdir(dirname($hotFile), 0777, true);
        file_put_contents($hotFile, 'http://localhost:5173');

        try {
            $this->app->detectEnvironment(fn () => 'local');
            Vite::shouldReceive('isRunningHot')->andReturnTrue();
            Vite::shouldReceive('hotFile')->andReturn($hotFile);
            Vite::shouldReceive('__invoke')->andReturn('');

            $response = $this->get('/')->assertOk();
            $csp = (string) $response->headers->get('Content-Security-Policy');

            expect($csp)
                ->toContain("script-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://code.jquery.com https://cdn.datatables.net http://localhost:5173")
                ->toContain("style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://cdn.datatables.net https://fonts.bunny.net http://localhost:5173")
                ->toContain('connect-src \'self\' wss: https: http://localhost:5173 ws://localhost:5173');
        } finally {
            @unlink($hotFile);
        }
    });

    it('permite el WebSocket de Reverb en desarrollo local', function () {
        config(['reverb.apps.apps.0.options' => [
            'host' => 'localhost',
            'port' => 8080,
            'scheme' => 'http',
        ]]);
        $this->app->detectEnvironment(fn () => 'local');

        $response = $this->get('/')->assertOk();
        $csp = (string) $response->headers->get('Content-Security-Policy');

        expect($csp)->toContain('ws://localhost:8080');
    });

    it('no permite el WebSocket de Reverb fuera de desarrollo local', function () {
        config(['reverb.apps.apps.0.options' => [
            'host' => 'localhost',
            'port' => 8080,
            'scheme' => 'http',
        ]]);

        $response = $this->get('/')->assertOk();
        $csp = (string) $response->headers->get('Content-Security-Policy');

        expect($csp)->not->toContain('ws://localhost:8080');
    });

    it('no permite el origen de Vite fuera de desarrollo local', function () {
        $hotFile = storage_path('framework/testing/hot');
        @mkdir(dirname($hotFile), 0777, true);
        file_put_contents($hotFile, 'http://localhost:5173');

        try {
            Vite::shouldReceive('isRunningHot')->andReturnTrue();
            Vite::shouldReceive('hotFile')->andReturn($hotFile);
            Vite::shouldReceive('__invoke')->andReturn('');

            $response = $this->get('/')->assertOk();
            $csp = (string) $response->headers->get('Content-Security-Policy');

            expect($csp)->not->toContain('http://localhost:5173');
        } finally {
            @unlink($hotFile);
        }
    });
});
