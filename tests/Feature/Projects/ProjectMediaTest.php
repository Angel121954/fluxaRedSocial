<?php

declare(strict_types=1);

use App\Models\Profile;
use App\Models\Project;
use App\Models\ProjectMedia;
use App\Models\User;
use App\Services\CloudinaryService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function projectMediaUser(): User
{
    $user = User::factory()->create(['onboarding_completed' => true]);
    Profile::factory()->for($user)->create(['visibility' => 'public']);

    return $user;
}

function projectMediaRecord(Project $project, array $overrides = []): ProjectMedia
{
    return ProjectMedia::create(array_merge([
        'project_id' => $project->id,
        'media_url' => 'https://res.cloudinary.com/demo/image/upload/img.jpg',
        'public_id' => 'projects/img1',
        'type' => 'image',
        'position' => 0,
    ], $overrides));
}

describe('Media de proyectos', function () {
    it('permite al dueño eliminar media de su proyecto', function () {
        $owner = projectMediaUser();
        $project = Project::factory()->public()->create(['user_id' => $owner->id]);
        $media = projectMediaRecord($project);

        $this->mock(CloudinaryService::class, function ($mock): void {
            $mock->shouldReceive('delete')
                ->once()
                ->with('projects/img1', 'image')
                ->andReturn(true);
        });

        $this->actingAs($owner)
            ->deleteJson(route('projects.media.destroy', [$project, $media]))
            ->assertOk()
            ->assertJson(['success' => true]);

        $this->assertDatabaseMissing('project_media', ['id' => $media->id]);
    });

    it('no llama a Cloudinary si la media no tiene public_id', function () {
        $owner = projectMediaUser();
        $project = Project::factory()->public()->create(['user_id' => $owner->id]);
        $media = projectMediaRecord($project, [
            'public_id' => null,
            'media_url' => 'https://example.com/imagen-externa.jpg',
        ]);

        $this->mock(CloudinaryService::class, function ($mock): void {
            $mock->shouldNotReceive('delete');
        });

        $this->actingAs($owner)
            ->deleteJson(route('projects.media.destroy', [$project, $media]))
            ->assertOk();

        $this->assertDatabaseMissing('project_media', ['id' => $media->id]);
    });

    it('rechaza eliminar una media que pertenece a otro proyecto', function () {
        $owner = projectMediaUser();
        $projectA = Project::factory()->public()->create(['user_id' => $owner->id]);
        $projectB = Project::factory()->public()->create(['user_id' => $owner->id]);
        $foreignMedia = projectMediaRecord($projectB, ['public_id' => 'projects/foreign']);

        $this->mock(CloudinaryService::class, function ($mock): void {
            $mock->shouldNotReceive('delete');
        });

        $this->actingAs($owner)
            ->deleteJson(route('projects.media.destroy', [$projectA, $foreignMedia]))
            ->assertNotFound();

        $this->assertDatabaseHas('project_media', ['id' => $foreignMedia->id]);
    });

    it('impide que un usuario ajeno elimine media del proyecto', function () {
        $owner = projectMediaUser();
        $intruder = projectMediaUser();
        $project = Project::factory()->public()->create(['user_id' => $owner->id]);
        $media = projectMediaRecord($project);

        $this->mock(CloudinaryService::class, function ($mock): void {
            $mock->shouldNotReceive('delete');
        });

        $this->actingAs($intruder)
            ->deleteJson(route('projects.media.destroy', [$project, $media]))
            ->assertForbidden();

        $this->assertDatabaseHas('project_media', ['id' => $media->id]);
    });
});
