<?php

declare(strict_types=1);

use App\Models\Profile;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function guestProjectRestrictionUser(): User
{
    $guest = User::factory()->create([
        'role' => 'guest',
        'onboarding_completed' => true,
    ]);

    Profile::factory()->for($guest)->create(['visibility' => 'public']);

    return $guest;
}

describe('Restricción de invitados en proyectos', function () {
    it('impide que un invitado publique un proyecto', function () {
        $guest = guestProjectRestrictionUser();

        $this->actingAs($guest)
            ->postJson(route('projects.store'), [
                'title' => 'Proyecto de invitado',
                'content' => 'Contenido suficiente para crear el proyecto.',
            ])
            ->assertForbidden();

        expect($guest->projects()->count())->toBe(0);
    });

    it('impide que un invitado edite un proyecto ajeno', function () {
        $guest = guestProjectRestrictionUser();
        $owner = User::factory()->create();
        $project = Project::factory()->public()->create(['user_id' => $owner->id]);

        $this->actingAs($guest)
            ->putJson(route('projects.update', $project), [
                'title' => 'Título modificado',
                'content' => 'Contenido modificado por un invitado.',
            ])
            ->assertForbidden();

        expect($project->fresh()->title)->not->toBe('Título modificado');
    });

    it('impide que un invitado elimine un proyecto', function () {
        $guest = guestProjectRestrictionUser();
        $owner = User::factory()->create();
        $project = Project::factory()->public()->create(['user_id' => $owner->id]);

        $this->actingAs($guest)
            ->deleteJson(route('projects.destroy', $project))
            ->assertForbidden();

        expect($project->fresh())->not->toBeNull();
    });
});
