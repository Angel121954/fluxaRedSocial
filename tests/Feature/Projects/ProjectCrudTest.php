<?php

declare(strict_types=1);

use App\Models\Profile;
use App\Models\Project;
use App\Models\Technology;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function projectCrudUser(): User
{
    $user = User::factory()->create(['onboarding_completed' => true]);
    Profile::factory()->for($user)->create(['visibility' => 'public']);

    return $user;
}

function projectCrudTechnology(string $name, string $slug): Technology
{
    return Technology::create([
        'name' => $name,
        'slug' => $slug,
        'category' => 'framework',
    ]);
}

function projectCrudPayload(array $overrides = []): array
{
    return array_merge([
        'title' => 'Proyecto de prueba',
        'content' => 'Contenido suficiente para publicar el proyecto.',
        'privacy' => 'public',
    ], $overrides);
}

describe('CRUD de proyectos', function () {
    it('crea un proyecto propio con tecnologías', function () {
        $user = projectCrudUser();
        $laravel = projectCrudTechnology('Laravel', 'laravel');
        $php = projectCrudTechnology('PHP', 'php');

        $response = $this->actingAs($user)
            ->postJson(route('projects.store'), projectCrudPayload([
                'title' => 'API de tareas',
                'techs' => ['Laravel', 'PHP'],
            ]));

        $response->assertCreated()
            ->assertJson([
                'success' => true,
                'message' => 'Proyecto publicado',
            ]);

        $project = Project::where('title', 'API de tareas')->firstOrFail();

        expect($project->user_id)->toBe($user->id)
            ->and($project->privacy)->toBe('public')
            ->and($project->slug)->not->toBeEmpty()
            ->and($project->technologies()->pluck('technologies.id')->sort()->values()->all())
            ->toBe(collect([$laravel->id, $php->id])->sort()->values()->all());
    });

    it('rechaza un proyecto con datos inválidos', function () {
        $user = projectCrudUser();

        $this->actingAs($user)
            ->postJson(route('projects.store'), [
                'title' => 'ab',
                'content' => 'corto',
                'privacy' => 'inventada',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['title', 'content', 'privacy']);

        expect(Project::count())->toBe(0);
    });

    it('permite al dueño editar su proyecto y resincronizar tecnologías', function () {
        $user = projectCrudUser();
        $oldTech = projectCrudTechnology('Vue', 'vue');
        $newTech = projectCrudTechnology('React', 'react');
        $project = Project::factory()->public()->create([
            'user_id' => $user->id,
            'title' => 'Título original',
        ]);
        $project->technologies()->attach($oldTech->id);

        $this->actingAs($user)
            ->putJson(route('projects.update', $project), projectCrudPayload([
                'title' => 'Título actualizado',
                'content' => 'Contenido actualizado del proyecto.',
                'privacy' => 'private',
                'techs' => ['React'],
            ]))
            ->assertOk()
            ->assertJson(['success' => true, 'message' => 'Proyecto actualizado.']);

        $project->refresh();

        expect($project->title)->toBe('Título actualizado')
            ->and($project->privacy)->toBe('private')
            ->and($project->technologies()->pluck('technologies.id')->all())->toBe([$newTech->id]);
    });

    it('devuelve los datos del proyecto al dueño en la edición JSON', function () {
        $owner = projectCrudUser();
        $project = Project::factory()->public()->create(['user_id' => $owner->id]);

        $this->actingAs($owner)
            ->getJson(route('projects.edit', $project))
            ->assertOk()
            ->assertJsonPath('id', $project->id)
            ->assertJsonStructure(['id', 'title', 'content', 'media', 'technologies']);
    });

    it('impide que otro usuario edite un proyecto ajeno', function () {
        $owner = projectCrudUser();
        $intruder = projectCrudUser();
        $project = Project::factory()->public()->create([
            'user_id' => $owner->id,
            'title' => 'Proyecto protegido',
        ]);

        $this->actingAs($intruder)
            ->putJson(route('projects.update', $project), projectCrudPayload([
                'title' => 'Título secuestrado',
            ]))
            ->assertForbidden();

        $this->actingAs($intruder)
            ->getJson(route('projects.edit', $project))
            ->assertForbidden();

        expect($project->fresh()->title)->toBe('Proyecto protegido');
    });

    it('permite al dueño eliminar su proyecto con soft delete', function () {
        $owner = projectCrudUser();
        $project = Project::factory()->public()->create(['user_id' => $owner->id]);

        $this->actingAs($owner)
            ->deleteJson(route('projects.destroy', $project))
            ->assertOk()
            ->assertJson(['success' => true, 'message' => 'Proyecto eliminado.']);

        $this->assertSoftDeleted('projects', ['id' => $project->id]);
    });

    it('impide que otro usuario elimine un proyecto ajeno', function () {
        $owner = projectCrudUser();
        $intruder = projectCrudUser();
        $project = Project::factory()->public()->create(['user_id' => $owner->id]);

        $this->actingAs($intruder)
            ->deleteJson(route('projects.destroy', $project))
            ->assertForbidden();

        $this->assertNotSoftDeleted('projects', ['id' => $project->id]);
    });
});
