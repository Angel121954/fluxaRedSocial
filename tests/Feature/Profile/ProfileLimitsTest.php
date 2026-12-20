<?php

declare(strict_types=1);

use App\Models\Profile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function profileLimitsUser(): User
{
    $user = User::factory()->create(['onboarding_completed' => true]);
    Profile::factory()->for($user)->create(['visibility' => 'public']);

    return $user;
}

function profileLimitsCredentialPayload(array $overrides = []): array
{
    return array_merge([
        'title' => 'Certificación de prueba',
        'issuer' => 'Instituto de pruebas',
        'type' => 'certification',
        'issued_at' => now()->subMonth()->toDateString(),
        'privacy' => 'public',
    ], $overrides);
}

function profileLimitsWorkPayload(array $overrides = []): array
{
    return array_merge([
        'type' => 'formal',
        'company' => 'Empresa de prueba',
        'position' => 'Desarrollador',
        'work_mode' => 'remote',
        'started_at' => now()->subYear()->toDateString(),
        'current' => '1',
    ], $overrides);
}

describe('Límites del perfil', function () {
    it('respeta el límite de educaciones definido en config/plans.php', function () {
        config(['plans.max_educations' => 1]);
        $user = profileLimitsUser();
        $payload = [
            'institution' => 'Universidad de prueba',
            'degree' => 'Ingeniería de Sistemas',
            'current' => '1',
        ];

        $this->actingAs($user)
            ->post(route('educations.store'), $payload)
            ->assertRedirect();

        $this->actingAs($user)
            ->from(route('educations.index'))
            ->post(route('educations.store'), $payload)
            ->assertSessionHas('error');

        expect($user->educations()->count())->toBe(1);
    });

    it('respeta el límite de certificaciones definido en config/plans.php', function () {
        config(['plans.max_credentials' => 1]);
        $user = profileLimitsUser();

        $this->actingAs($user)
            ->post(route('credentials.store'), profileLimitsCredentialPayload())
            ->assertRedirect(route('credentials.index'));

        $this->actingAs($user)
            ->from(route('credentials.index'))
            ->post(route('credentials.store'), profileLimitsCredentialPayload(['title' => 'Segunda certificación']))
            ->assertSessionHasErrors('title');

        expect($user->credentials()->count())->toBe(1);
    });

    it('respeta el límite de experiencias laborales definido en config/plans.php', function () {
        config(['plans.max_work_experiences' => 1]);
        $user = profileLimitsUser();

        $this->actingAs($user)
            ->post(route('work-experiences.store'), profileLimitsWorkPayload())
            ->assertRedirect(route('work-experiences.index'));

        $this->actingAs($user)
            ->from(route('work-experiences.index'))
            ->post(route('work-experiences.store'), profileLimitsWorkPayload(['company' => 'Segunda empresa']))
            ->assertSessionHasErrors('company');

        expect($user->workExperiences()->count())->toBe(1);
    });
});
