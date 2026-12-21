<?php

declare(strict_types=1);

use App\Models\Profile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function publicProfileUser(array $profile = []): User
{
    $user = User::factory()->create(['role' => 'user']);
    Profile::factory()->for($user)->create($profile);

    return $user;
}

describe('Perfil público', function () {
    it('permite ver un perfil público sin autenticación', function () {
        $user = publicProfileUser(['visibility' => 'public', 'bio' => 'Hola comunidad']);

        $this->get(route('profile.show', $user->username))
            ->assertOk()
            ->assertSee($user->name)
            ->assertSee('Iniciar sesión');
    });

    it('responde 404 a visitantes en un perfil privado', function () {
        $user = publicProfileUser(['visibility' => 'private']);

        $this->get(route('profile.show', $user->username))->assertNotFound();
    });

    it('responde 404 a visitantes en un perfil solo para seguidores', function () {
        $user = publicProfileUser(['visibility' => 'followers']);

        $this->get(route('profile.show', $user->username))->assertNotFound();
    });

    it('permite al dueño ver su perfil privado cuando está autenticado', function () {
        $user = publicProfileUser(['visibility' => 'private']);

        $this->actingAs($user)
            ->get(route('profile.show', $user->username))
            ->assertOk();
    });

    it('expone metadatos sociales y datos estructurados del perfil', function () {
        $user = publicProfileUser([
            'visibility' => 'public',
            'bio' => 'Desarrolladora backend apasionada por Laravel.',
            'specialty' => 'backend',
        ]);

        $this->get(route('profile.show', $user->username))
            ->assertOk()
            ->assertSee('<meta property="og:type" content="profile">', false)
            ->assertSee('rel="canonical"', false)
            ->assertSee('application/ld+json', false)
            ->assertSee($user->name);
    });

    it('muestra especialidad, intención, ubicación y enlaces sociales en la cabecera', function () {
        $user = publicProfileUser([
            'visibility' => 'public',
            'specialty' => 'fullstack',
            'intent' => 'collaborate',
            'city' => 'Medellín',
            'country' => 'Colombia',
            'website_url' => 'https://www.fluxa.dev/',
            'github_url' => 'https://github.com/fluxadev',
            'linkedin_url' => 'https://linkedin.com/in/fluxadev',
        ]);

        $response = $this->get(route('profile.show', $user->username));

        $response->assertOk()
            ->assertSee('Full Stack')
            ->assertSee('Busco colaborar en proyectos')
            ->assertSee('Medellín, Colombia')
            ->assertSee('fluxa.dev')
            ->assertSee('href="https://github.com/fluxadev"', false)
            ->assertSee('href="https://linkedin.com/in/fluxadev"', false);
    });

    it('omite el párrafo de biografía cuando el usuario no tiene bio', function () {
        $user = publicProfileUser([
            'visibility' => 'public',
            'bio' => null,
        ]);

        $response = $this->get(route('profile.show', $user->username));

        $response->assertOk()
            ->assertDontSee('<p class="bio">', false);
    });

    it('muestra el botón visible de editar perfil cuando el usuario visita su propio perfil', function () {
        $user = User::factory()->create([
            'role' => 'user',
            'onboarding_completed' => true,
        ]);
        Profile::factory()->for($user)->create(['visibility' => 'public']);

        $response = $this->actingAs($user)
            ->get(route('profile.index'));

        $response->assertOk()
            ->assertSee('class="btn-edit-profile"', false)
            ->assertSee('Editar perfil');
    });
});
