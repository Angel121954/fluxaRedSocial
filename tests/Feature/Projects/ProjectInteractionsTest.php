<?php

declare(strict_types=1);

use App\Models\Profile;
use App\Models\Project;
use App\Models\ProjectBookmark;
use App\Models\ProjectLike;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function projectInteractionUser(): User
{
    $user = User::factory()->create(['onboarding_completed' => true]);
    Profile::factory()->for($user)->create(['visibility' => 'public']);

    return $user;
}

describe('Likes y bookmarks de proyectos', function () {
    it('alterna el like y actualiza el contador del proyecto', function () {
        $owner = projectInteractionUser();
        $viewer = projectInteractionUser();
        $project = Project::factory()->public()->create([
            'user_id' => $owner->id,
            'likes_count' => 0,
        ]);

        $this->actingAs($viewer)
            ->postJson(route('projects.like', $project))
            ->assertOk()
            ->assertJson(['is_liked' => true, 'likes_count' => 1]);

        $this->assertDatabaseHas('project_likes', [
            'user_id' => $viewer->id,
            'project_id' => $project->id,
        ]);
        expect($project->fresh()->likes_count)->toBe(1);

        $this->actingAs($viewer)
            ->postJson(route('projects.like', $project))
            ->assertOk()
            ->assertJson(['is_liked' => false, 'likes_count' => 0]);

        $this->assertDatabaseMissing('project_likes', [
            'user_id' => $viewer->id,
            'project_id' => $project->id,
        ]);
        expect($project->fresh()->likes_count)->toBe(0);
    });

    it('alterna el bookmark del usuario autenticado', function () {
        $owner = projectInteractionUser();
        $viewer = projectInteractionUser();
        $project = Project::factory()->public()->create(['user_id' => $owner->id]);

        $this->actingAs($viewer)
            ->postJson(route('projects.bookmark', $project))
            ->assertOk()
            ->assertJson(['is_bookmarked' => true]);

        expect(ProjectBookmark::where('user_id', $viewer->id)
            ->where('project_id', $project->id)->exists())->toBeTrue();

        $this->actingAs($viewer)
            ->postJson(route('projects.bookmark', $project))
            ->assertOk()
            ->assertJson(['is_bookmarked' => false]);

        expect(ProjectBookmark::where('user_id', $viewer->id)
            ->where('project_id', $project->id)->exists())->toBeFalse();
    });

    it('impide dar like o guardar un proyecto privado ajeno', function () {
        $owner = projectInteractionUser();
        $viewer = projectInteractionUser();
        $project = Project::factory()->private()->create([
            'user_id' => $owner->id,
            'likes_count' => 0,
        ]);

        $this->actingAs($viewer)
            ->postJson(route('projects.like', $project))
            ->assertForbidden();

        $this->actingAs($viewer)
            ->postJson(route('projects.bookmark', $project))
            ->assertForbidden();

        expect(ProjectLike::count())->toBe(0)
            ->and(ProjectBookmark::count())->toBe(0)
            ->and($project->fresh()->likes_count)->toBe(0);
    });
});
