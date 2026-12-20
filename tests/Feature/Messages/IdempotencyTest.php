<?php

declare(strict_types=1);

use App\Models\Conversation;
use App\Models\Message;
use App\Models\Profile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function idempotencyMessageUser(): User
{
    $user = User::factory()->create(['onboarding_completed' => true]);
    Profile::factory()->for($user)->create(['accept_messages' => true]);

    return $user;
}

describe('Idempotencia de mensajes', function () {
    it('no duplica un mensaje cuando se repite la misma clave de idempotencia', function () {
        $sender = idempotencyMessageUser();
        $recipient = idempotencyMessageUser();
        $conversation = Conversation::create([
            'user_a_id' => $sender->id,
            'user_b_id' => $recipient->id,
        ]);

        $headers = ['Idempotency-Key' => 'mensaje-idempotente-1'];

        $first = $this->actingAs($sender)
            ->withHeaders($headers)
            ->postJson(route('messages.store', $conversation), ['body' => 'Hola una vez'])
            ->assertOk();

        $second = $this->actingAs($sender)
            ->withHeaders($headers)
            ->postJson(route('messages.store', $conversation), ['body' => 'Hola una vez'])
            ->assertOk();

        expect($second->json('id'))->toBe($first->json('id'))
            ->and(Message::where('conversation_id', $conversation->id)->count())->toBe(1);
    });

    it('crea mensajes nuevos cuando cambia la clave de idempotencia', function () {
        $sender = idempotencyMessageUser();
        $recipient = idempotencyMessageUser();
        $conversation = Conversation::create([
            'user_a_id' => $sender->id,
            'user_b_id' => $recipient->id,
        ]);

        $this->actingAs($sender)
            ->withHeaders(['Idempotency-Key' => 'mensaje-idempotente-2'])
            ->postJson(route('messages.store', $conversation), ['body' => 'Primero'])
            ->assertOk();

        $this->actingAs($sender)
            ->withHeaders(['Idempotency-Key' => 'mensaje-idempotente-3'])
            ->postJson(route('messages.store', $conversation), ['body' => 'Segundo'])
            ->assertOk();

        expect(Message::where('conversation_id', $conversation->id)->count())->toBe(2);
    });
});
