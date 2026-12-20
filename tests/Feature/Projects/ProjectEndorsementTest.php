<?php

declare(strict_types=1);

use App\Models\Profile;
use App\Models\Project;
use App\Models\SkillEndorsement;
use App\Models\User;
use App\Models\UserBlock;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function projectEndorsementUser(): User
{
    $user = User::factory()->create(['onboarding_completed' => true]);
    Profile::factory()->for($user)->create(['visibility' => 'public']);

    return $user;
}

describe('Endorsements de proyectos', function () {
    it('rechaza un skill_type inválido', function () {
        $owner = projectEndorsementUser();
        $viewer = projectEndorsementUser();
        $project = Project::factory()->public()->create(['user_id' => $owner->id]);

        $this->actingAs($viewer)
            ->postJson(route('projects.endorse', $project), ['skill_type' => 'inventada'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('skill_type');

        expect(SkillEndorsement::count())->toBe(0);
    });

    it('impide endorsar el proyecto propio', function () {
        $owner = projectEndorsementUser();
        $project = Project::factory()->public()->create(['user_id' => $owner->id]);

        $this->actingAs($owner)
            ->postJson(route('projects.endorse', $project), ['skill_type' => 'collaboration'])
            ->assertForbidden();

        expect(SkillEndorsement::count())->toBe(0);
    });

    it('agrega y quita el endorsement al repetir la misma habilidad', function () {
        $owner = projectEndorsementUser();
        $viewer = projectEndorsementUser();
        $project = Project::factory()->public()->create(['user_id' => $owner->id]);

        $first = $this->actingAs($viewer)
            ->postJson(route('projects.endorse', $project), ['skill_type' => 'collaboration'])
            ->assertOk();

        expect($first->json('is_endorsed'))->toBeTrue()
            ->and($first->json('user_endorsement'))->toBe('collaboration')
            ->and(SkillEndorsement::count())->toBe(1);

        $second = $this->actingAs($viewer)
            ->postJson(route('projects.endorse', $project), ['skill_type' => 'collaboration'])
            ->assertOk();

        expect($second->json('is_endorsed'))->toBeFalse()
            ->and($second->json('user_endorsement'))->toBeNull()
            ->and(SkillEndorsement::count())->toBe(0);
    });

    it('reemplaza el endorsement cuando cambia la habilidad', function () {
        $owner = projectEndorsementUser();
        $viewer = projectEndorsementUser();
        $project = Project::factory()->public()->create(['user_id' => $owner->id]);

        $this->actingAs($viewer)
            ->postJson(route('projects.endorse', $project), ['skill_type' => 'collaboration'])
            ->assertOk();

        $response = $this->actingAs($viewer)
            ->postJson(route('projects.endorse', $project), ['skill_type' => 'leadership'])
            ->assertOk();

        expect($response->json('is_endorsed'))->toBeTrue()
            ->and($response->json('user_endorsement'))->toBe('leadership')
            ->and(SkillEndorsement::count())->toBe(1)
            ->and(SkillEndorsement::first()->skill_type)->toBe('leadership');
    });

    it('impide endorsar un proyecto privado ajeno', function () {
        $owner = projectEndorsementUser();
        $viewer = projectEndorsementUser();
        $project = Project::factory()->private()->create(['user_id' => $owner->id]);

        $this->actingAs($viewer)
            ->postJson(route('projects.endorse', $project), ['skill_type' => 'architecture'])
            ->assertForbidden();

        expect(SkillEndorsement::count())->toBe(0);
    });

    it('impide endorsar el proyecto de un usuario bloqueado', function () {
        $owner = projectEndorsementUser();
        $viewer = projectEndorsementUser();
        $project = Project::factory()->public()->create(['user_id' => $owner->id]);

        UserBlock::create([
            'blocker_id' => $viewer->id,
            'blocked_id' => $owner->id,
        ]);

        $this->actingAs($viewer)
            ->postJson(route('projects.endorse', $project), ['skill_type' => 'logical_thinking'])
            ->assertForbidden();

        expect(SkillEndorsement::count())->toBe(0);
    });
});
