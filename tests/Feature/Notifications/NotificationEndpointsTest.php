<?php

declare(strict_types=1);

use App\Models\Notification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function notificationEndpointUser(): User
{
    return User::factory()->create(['onboarding_completed' => true]);
}

function notificationEndpointRecord(User $user, array $overrides = []): Notification
{
    return Notification::create(array_merge([
        'user_id' => $user->id,
        'type' => Notification::TYPE_FOLLOW,
        'title' => 'Nuevo seguidor',
        'body' => 'Alguien comenzó a seguirte',
        'link' => '/profile/otro',
        'is_read' => false,
    ], $overrides));
}

describe('Endpoints de notificaciones', function () {
    it('lista solo las notificaciones del usuario autenticado', function () {
        $user = notificationEndpointUser();
        $other = notificationEndpointUser();
        $own = notificationEndpointRecord($user);
        $foreign = notificationEndpointRecord($other);

        $this->actingAs($user)
            ->getJson(route('notifications.list'))
            ->assertOk()
            ->assertJsonCount(1, 'notifications')
            ->assertJsonPath('notifications.0.id', $own->id)
            ->assertJsonPath('unread_count', 1)
            ->assertJsonMissing(['id' => $foreign->id]);
    });

    it('marca como leída solo una notificación propia', function () {
        $user = notificationEndpointUser();
        $notification = notificationEndpointRecord($user);

        $this->actingAs($user)
            ->patchJson(route('notifications.markAsRead', $notification))
            ->assertOk()
            ->assertJson(['message' => 'Notificación marcada como leída']);

        expect($notification->fresh()->is_read)->toBeTrue()
            ->and($notification->fresh()->read_at)->not->toBeNull();
    });

    it('impide marcar o eliminar notificaciones ajenas', function () {
        $owner = notificationEndpointUser();
        $intruder = notificationEndpointUser();
        $notification = notificationEndpointRecord($owner);

        $this->actingAs($intruder)
            ->patchJson(route('notifications.markAsRead', $notification))
            ->assertForbidden();

        $this->actingAs($intruder)
            ->deleteJson(route('notifications.destroy', $notification))
            ->assertForbidden();

        expect($notification->fresh()->is_read)->toBeFalse();
    });

    it('marca todas las notificaciones propias como leídas sin tocar las ajenas', function () {
        $user = notificationEndpointUser();
        $other = notificationEndpointUser();
        notificationEndpointRecord($user);
        notificationEndpointRecord($user);
        $foreign = notificationEndpointRecord($other);

        $this->actingAs($user)
            ->patchJson(route('notifications.markAllAsRead'))
            ->assertOk()
            ->assertJson(['message' => 'Todas las notificaciones marcadas como leídas']);

        expect(Notification::where('user_id', $user->id)->where('is_read', false)->count())->toBe(0)
            ->and($foreign->fresh()->is_read)->toBeFalse();
    });

    it('devuelve el contador de no leídas y elimina una notificación propia', function () {
        $user = notificationEndpointUser();
        $notification = notificationEndpointRecord($user);

        $this->actingAs($user)
            ->getJson(route('notifications.unread'))
            ->assertOk()
            ->assertJson(['count' => 1]);

        $this->actingAs($user)
            ->deleteJson(route('notifications.destroy', $notification))
            ->assertOk()
            ->assertJson(['success' => true]);

        expect(Notification::find($notification->id))->toBeNull();
    });
});
