<?php

declare(strict_types=1);

use App\Models\Profile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function profileConfigurationUser(): User
{
    $user = User::factory()->create(['onboarding_completed' => true]);
    Profile::factory()->for($user)->create([
        'visibility' => 'public',
        'website_url' => null,
        'github_url' => null,
        'twitter_url' => null,
        'linkedin_url' => null,
    ]);

    return $user;
}

function profileConfigurationPayload(array $overrides = []): array
{
    return array_merge([
        'name' => 'Ana Dev',
        'username' => 'ana_dev',
        'bio' => 'Desarrolladora full stack enfocada en Laravel.',
        'intent' => null,
        'website_url' => null,
        'github_url' => null,
        'twitter_url' => null,
        'linkedin_url' => null,
        'birth_date' => null,
        'gender' => null,
    ], $overrides);
}

describe('Configuración del perfil', function () {
    it('rechaza URLs de perfil con esquemas distintos de http o https', function () {
        $user = profileConfigurationUser();
        $maliciousUrl = 'javascript://example.com/%0aalert(1)';

        foreach (['website_url', 'github_url', 'twitter_url', 'linkedin_url'] as $field) {
            $this->actingAs($user)
                ->from(route('configuration.index'))
                ->patch(route('configuration.edit'), profileConfigurationPayload([$field => $maliciousUrl]))
                ->assertSessionHasErrors($field);
        }

        expect($user->profile->fresh()->website_url)->toBeNull();
    });

    it('acepta URLs http y https válidas', function () {
        $user = profileConfigurationUser();

        $this->actingAs($user)
            ->patch(route('configuration.edit'), profileConfigurationPayload([
                'website_url' => 'https://example.com',
                'github_url' => 'https://github.com/ana',
            ]))
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        expect($user->profile->fresh()->website_url)->toBe('https://example.com')
            ->and($user->profile->fresh()->github_url)->toBe('https://github.com/ana');
    });

    it('rechaza un username con formato inválido al actualizar el perfil', function () {
        $user = profileConfigurationUser();

        $this->actingAs($user)
            ->from(route('configuration.index'))
            ->patch(route('configuration.edit'), profileConfigurationPayload([
                'username' => 'nombre con espacios!',
            ]))
            ->assertSessionHasErrors('username');

        expect($user->fresh()->username)->not->toBe('nombre con espacios!');
    });

    it('rechaza un username reservado al actualizar el perfil', function () {
        $user = profileConfigurationUser();

        $this->actingAs($user)
            ->from(route('configuration.index'))
            ->patch(route('configuration.edit'), profileConfigurationPayload([
                'username' => 'admin',
            ]))
            ->assertSessionHasErrors('username');
    });
});
