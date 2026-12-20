<?php

declare(strict_types=1);

use App\Models\NotificationPreference;
use App\Models\Profile;
use App\Models\Technology;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function profileSettingsUser(): User
{
    $user = User::factory()->create(['onboarding_completed' => true]);
    Profile::factory()->for($user)->create(['visibility' => 'public']);
    NotificationPreference::create(['user_id' => $user->id]);

    return $user;
}

function profileSettingsTechnology(string $name, string $slug): Technology
{
    return Technology::create([
        'name' => $name,
        'slug' => $slug,
        'category' => 'framework',
    ]);
}

describe('Preferencias del perfil', function () {
    it('actualiza la privacidad y el consentimiento de mensajes', function () {
        $user = profileSettingsUser();

        $this->actingAs($user)
            ->patch(route('privacy.update'), [
                'visibility' => 'private',
                'accept_messages' => '1',
                'show_email' => '1',
                'show_favorites' => '1',
            ])
            ->assertRedirect();

        $profile = $user->profile->fresh();

        expect($profile->visibility)->toBe('private')
            ->and($profile->accept_messages)->toBeTrue()
            ->and($profile->show_email)->toBeTrue()
            ->and($profile->show_favorites)->toBeTrue();

        $this->actingAs($user)
            ->patch(route('privacy.update'), [
                'accept_messages' => '0',
                'show_email' => '0',
                'show_favorites' => '0',
            ])
            ->assertRedirect();

        $profile = $profile->fresh();

        expect($profile->visibility)->toBe('public')
            ->and($profile->accept_messages)->toBeFalse()
            ->and($profile->show_email)->toBeFalse()
            ->and($profile->show_favorites)->toBeFalse();
    });

    it('actualiza las preferencias de notificaciones del usuario', function () {
        $user = profileSettingsUser();

        $this->actingAs($user)
            ->patch(route('notification-preference.update'), [
                'email_enabled' => '1',
                'push_enabled' => '1',
                'notify_comments' => '0',
                'notify_followers' => '1',
                'notify_mentions' => '0',
                'weekly_summary' => '1',
            ])
            ->assertRedirect();

        $preferences = $user->notificationPreferences()->first();

        expect($preferences->email_enabled)->toBeTrue()
            ->and($preferences->push_enabled)->toBeTrue()
            ->and($preferences->notify_comments)->toBeFalse()
            ->and($preferences->notify_followers)->toBeTrue()
            ->and($preferences->notify_mentions)->toBeFalse()
            ->and($preferences->weekly_summary)->toBeTrue();
    });

    it('limita a dos las tecnologías destacadas por categoría', function () {
        $user = profileSettingsUser();
        $first = profileSettingsTechnology('Laravel Test', 'laravel-test');
        $second = profileSettingsTechnology('Symfony Test', 'symfony-test');
        $third = profileSettingsTechnology('Django Test', 'django-test');

        $this->actingAs($user)
            ->postJson(route('profile.technologies.update'), [
                'technologies' => [$first->id, $second->id, $third->id],
            ])
            ->assertOk();

        $this->actingAs($user)
            ->postJson(route('profile.technologies.favorite', $first))
            ->assertOk()
            ->assertJson(['is_favorite' => true]);

        $this->actingAs($user)
            ->postJson(route('profile.technologies.favorite', $second))
            ->assertOk()
            ->assertJson(['is_favorite' => true]);

        $this->actingAs($user)
            ->postJson(route('profile.technologies.favorite', $third))
            ->assertStatus(422)
            ->assertJson(['success' => false]);
    });
});
