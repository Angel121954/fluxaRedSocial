<?php

declare(strict_types=1);

use App\Models\Profile;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function cvSettingsUser(): User
{
    $user = User::factory()->create(['onboarding_completed' => true]);
    Profile::factory()->for($user)->create([
        'visibility' => 'public',
        'cv_settings' => [
            'format' => 'pdf',
            'show_projects' => true,
            'selected_project_ids' => [],
            'section_order' => ['projects'],
        ],
    ]);

    return $user;
}

describe('Configuración del CV', function () {
    it('guarda las preferencias y proyectos seleccionados', function () {
        $user = cvSettingsUser();
        $project = Project::factory()->public()->create(['user_id' => $user->id]);

        $this->actingAs($user)
            ->put(route('cv.update'), [
                'format' => 'json',
                'show_projects' => '1',
                'selected_project_ids' => [$project->id],
                'section_order' => ['projects', 'skills'],
            ])
            ->assertRedirect();

        $settings = $user->profile->fresh()->cv_settings;

        expect($settings['format'])->toBe('json')
            ->and($settings['show_projects'])->toBeTrue()
            ->and($settings['selected_project_ids'])->toBe([$project->id])
            ->and($settings['section_order'])->toBe(['projects', 'skills']);
    });

    it('rechaza más de tres proyectos seleccionados para el CV', function () {
        $user = cvSettingsUser();
        $projects = Project::factory()->count(4)->public()->create(['user_id' => $user->id]);

        $this->actingAs($user)
            ->putJson(route('cv.update.projects'), [
                'selected_project_ids' => $projects->pluck('id')->all(),
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('selected_project_ids');
    });

    it('rechaza seleccionar proyectos que pertenecen a otro usuario', function () {
        $user = cvSettingsUser();
        $other = cvSettingsUser();
        $foreignProject = Project::factory()->public()->create(['user_id' => $other->id]);

        $this->actingAs($user)
            ->putJson(route('cv.update.projects'), [
                'selected_project_ids' => [$foreignProject->id],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('selected_project_ids.0');
    });

    it('restaura la configuración del CV a los valores por defecto', function () {
        $user = cvSettingsUser();

        $this->actingAs($user)
            ->get(route('cv.restore'))
            ->assertRedirect(route('cv.edit'));

        expect($user->profile->fresh()->cv_settings)->toBeNull();
    });
});
