<?php

declare(strict_types=1);

use App\Models\Notification;
use App\Models\Profile;
use App\Models\Project;
use App\Models\User;
use App\Services\ProjectService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function likeGroupingUser(array $overrides = []): User
{
    $user = User::factory()->create($overrides);
    Profile::factory()->for($user)->create();

    return $user;
}

describe('Agrupación de notificaciones de likes', function () {
    it('agrupa varios likes en una sola notificación', function () {
        $owner = likeGroupingUser();
        $firstLiker = likeGroupingUser(['name' => 'Primera Persona']);
        $secondLiker = likeGroupingUser(['name' => 'Segunda Persona']);
        $project = Project::factory()->public()->for($owner)->create();

        $service = app(ProjectService::class);

        $service->toggleLike($project, $firstLiker->id);
        $service->toggleLike($project, $secondLiker->id);

        $notifications = Notification::query()
            ->where('user_id', $owner->id)
            ->where('type', Notification::TYPE_LIKE)
            ->get();

        expect($notifications)->toHaveCount(1)
            ->and($notifications->first()->group_count)->toBe(2)
            ->and($notifications->first()->from_user_id)->toBe($secondLiker->id)
            ->and($notifications->first()->body)->toContain('1 persona más dio like');
    });

    it('crea una notificación nueva después de leer la anterior', function () {
        $owner = likeGroupingUser();
        $firstLiker = likeGroupingUser();
        $secondLiker = likeGroupingUser();
        $project = Project::factory()->public()->for($owner)->create();

        $service = app(ProjectService::class);

        $service->toggleLike($project, $firstLiker->id);
        Notification::query()->where('user_id', $owner->id)->update(['is_read' => true]);
        $service->toggleLike($project, $secondLiker->id);

        $notifications = Notification::query()
            ->where('user_id', $owner->id)
            ->where('type', Notification::TYPE_LIKE)
            ->orderBy('id')
            ->get();

        expect($notifications)->toHaveCount(2)
            ->and($notifications->first()->group_count)->toBe(1)
            ->and($notifications->last()->group_count)->toBe(1);
    });
});
