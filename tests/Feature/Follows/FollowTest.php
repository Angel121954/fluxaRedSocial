<?php

declare(strict_types=1);

use App\Models\Notification;
use App\Models\Profile;
use App\Models\User;
use App\Models\UserBlock;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function followTestUser(): User
{
    $user = User::factory()->create(['onboarding_completed' => true]);
    Profile::factory()->for($user)->create(['visibility' => 'public', 'avatar' => null]);

    return $user;
}

describe('Seguir usuarios', function () {
    it('crea el follow y notifica al usuario seguido', function () {
        $follower = followTestUser();
        $target = followTestUser();

        $this->actingAs($follower)
            ->postJson(route('users.follow', $target))
            ->assertOk()
            ->assertJson([
                'following' => true,
                'followers_count' => 1,
                'following_count' => 0,
            ]);

        $this->assertDatabaseHas('follows', [
            'follower_id' => $follower->id,
            'followed_id' => $target->id,
        ]);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $target->id,
            'type' => Notification::TYPE_FOLLOW,
            'from_user_id' => $follower->id,
        ]);
    });

    it('elimina el follow al volver a pulsar seguir', function () {
        $follower = followTestUser();
        $target = followTestUser();
        $follower->follows()->attach($target->id);

        $this->actingAs($follower)
            ->postJson(route('users.follow', $target))
            ->assertOk()
            ->assertJson(['following' => false, 'followers_count' => 0]);

        $this->assertDatabaseMissing('follows', [
            'follower_id' => $follower->id,
            'followed_id' => $target->id,
        ]);
    });

    it('impide que un usuario se siga a sí mismo', function () {
        $user = followTestUser();

        $this->actingAs($user)
            ->postJson(route('users.follow', $user))
            ->assertStatus(400)
            ->assertJson(['message' => 'No puedes seguirte a ti mismo']);
    });

    it('excluye seguidores bloqueados del listado', function () {
        $owner = followTestUser();
        $viewer = followTestUser();
        $blockedFollower = followTestUser();
        $visibleFollower = followTestUser();

        $blockedFollower->follows()->attach($owner->id);
        $visibleFollower->follows()->attach($owner->id);
        UserBlock::create([
            'blocker_id' => $viewer->id,
            'blocked_id' => $blockedFollower->id,
        ]);

        $this->actingAs($viewer)
            ->getJson(route('users.followers', $owner))
            ->assertOk()
            ->assertJsonCount(1, 'followers')
            ->assertJsonPath('followers.0.id', $visibleFollower->id)
            ->assertJsonMissing(['id' => $blockedFollower->id]);
    });
});
