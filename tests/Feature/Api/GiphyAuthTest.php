<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('Endpoints de GIPHY', function () {
    it('exige autenticación para consultar GIPHY', function () {
        $this->getJson(route('giphy.trending'))
            ->assertUnauthorized();
    });

    it('valida la longitud de la búsqueda de GIPHY', function () {
        $user = User::factory()->create(['onboarding_completed' => true]);

        $this->actingAs($user)
            ->getJson(route('giphy.search', ['q' => str_repeat('a', 51)]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('q');
    });
});
