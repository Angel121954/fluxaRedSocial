<?php

declare(strict_types=1);

use App\Models\Profile;
use App\Models\Project;
use App\Models\Technology;
use App\Models\User;
use App\Models\WorkExperience;
use App\Services\InferredStackService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function inferredStackUser(): User
{
    $user = User::factory()->create(['onboarding_completed' => true]);
    Profile::factory()->for($user)->create(['visibility' => 'public']);

    return $user;
}

function inferredStackTechnology(string $name): Technology
{
    return Technology::create([
        'name' => $name,
        'slug' => strtolower($name),
        'category' => 'framework',
    ]);
}

describe('Stack inferido', function () {
    it('sugiere tecnologías de proyectos y experiencias que el usuario no declaró', function () {
        $user = inferredStackUser();
        $other = inferredStackUser();

        $php = inferredStackTechnology('PHP');
        $laravel = inferredStackTechnology('Laravel');
        $mysql = inferredStackTechnology('MySQL');
        $docker = inferredStackTechnology('Docker');
        $redis = inferredStackTechnology('Redis');

        $user->technologies()->attach($php->id);

        $first = Project::factory()->public()->create(['user_id' => $user->id]);
        $first->technologies()->attach([$php->id, $laravel->id]);

        $second = Project::factory()->public()->create(['user_id' => $user->id]);
        $second->technologies()->attach([$laravel->id, $mysql->id]);

        $experience = WorkExperience::create([
            'user_id' => $user->id,
            'company' => 'Acme',
            'position' => 'Backend Developer',
            'started_at' => now()->subYear()->toDateString(),
        ]);
        $experience->technologies()->attach([$laravel->id, $docker->id]);

        $foreign = Project::factory()->public()->create(['user_id' => $other->id]);
        $foreign->technologies()->attach($redis->id);

        $suggested = app(InferredStackService::class)->suggestFor($user);

        expect($suggested->pluck('id')->all())
            ->not->toContain($php->id)
            ->not->toContain($redis->id)
            ->toContain($laravel->id, $mysql->id, $docker->id)
            ->and($suggested->first()->id)->toBe($laravel->id);
    });

    it('ignora tecnologías de proyectos eliminados', function () {
        $user = inferredStackUser();
        $redis = inferredStackTechnology('Redis');

        $project = Project::factory()->public()->create(['user_id' => $user->id]);
        $project->technologies()->attach($redis->id);
        $project->delete();

        expect(app(InferredStackService::class)->suggestFor($user))->toBeEmpty();
    });

    it('muestra las sugerencias solo en el perfil del dueño', function () {
        $owner = inferredStackUser();
        $viewer = inferredStackUser();
        $vue = inferredStackTechnology('Vue');

        $project = Project::factory()->public()->create(['user_id' => $owner->id]);
        $project->technologies()->attach($vue->id);

        $this->actingAs($owner)
            ->get(route('profile.index'))
            ->assertOk()
            ->assertSee('Sugeridas para ti');

        $this->actingAs($viewer)
            ->get(route('profile.show', $owner->username))
            ->assertOk()
            ->assertDontSee('Sugeridas para ti')
            ->assertDontSee('Sugerencias para tu stack');
    });

    it('añade tecnologías sugeridas sin eliminar las declaradas ni sus favoritas', function () {
        $user = inferredStackUser();
        $existing = inferredStackTechnology('PHP');
        $favorite = inferredStackTechnology('Laravel');
        $suggested = inferredStackTechnology('Docker');

        $user->technologies()->attach($existing->id);
        $user->technologies()->attach($favorite->id, ['is_favorite' => true]);

        $this->actingAs($user)
            ->postJson(route('profile.technologies.add'), [
                'technologies' => [$suggested->id],
            ])
            ->assertOk()
            ->assertJson(['success' => true]);

        $attached = $user->technologies()->get();

        expect($attached->pluck('id')->all())
            ->toContain($existing->id, $favorite->id, $suggested->id)
            ->and((bool) $attached->firstWhere('id', $favorite->id)->pivot->is_favorite)->toBeTrue();
    });

    it('valida que las tecnologías añadidas existan', function () {
        $user = inferredStackUser();

        $this->actingAs($user)
            ->postJson(route('profile.technologies.add'), [
                'technologies' => [999999],
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('technologies.0');
    });
});
