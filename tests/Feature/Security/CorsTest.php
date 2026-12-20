<?php

declare(strict_types=1);

describe('Configuración CORS', function () {
    it('restringe los orígenes permitidos al dominio de la aplicación', function () {
        expect(config('cors.allowed_origins'))
            ->toBe([config('app.url')])
            ->not->toContain('*');

        expect(config('cors.allowed_headers'))
            ->toContain('Content-Type')
            ->toContain('X-CSRF-TOKEN')
            ->not->toContain('*');
    });

    it('no devuelve cabecera CORS para un origen no permitido', function () {
        $this->get('/api/locations/countries', ['Origin' => 'https://evil.example'])
            ->assertOk()
            ->assertHeaderMissing('Access-Control-Allow-Origin');
    });

    it('devuelve cabecera CORS para el origen permitido', function () {
        $this->get('/api/locations/countries', ['Origin' => config('app.url')])
            ->assertOk()
            ->assertHeader('Access-Control-Allow-Origin', config('app.url'));
    });
});
