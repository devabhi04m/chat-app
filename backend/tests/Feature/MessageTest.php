<?php

namespace Tests\Feature;

use App\Events\MessageSent;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class MessageTest extends TestCase
{
    use RefreshDatabase;

    private function actingUser(): array
    {
        $user = User::factory()->create();
        $token = auth('api')->login($user);

        return [$user, $token];
    }

    private function conversationWith(User ...$users): Conversation
    {
        $conversation = Conversation::factory()->create();
        $conversation->participants()->attach(collect($users)->pluck('id'));

        return $conversation;
    }

    public function test_participant_can_send_a_message(): void
    {
        [$user, $token] = $this->actingUser();
        $other = User::factory()->create();
        $conversation = $this->conversationWith($user, $other);

        $response = $this->withHeader('Authorization', "Bearer $token")
            ->postJson("/api/v1/conversations/{$conversation->id}/messages", ['body' => 'Hello there']);

        $response->assertCreated()->assertJsonPath('data.body', 'Hello there');
        $this->assertDatabaseHas('messages', ['body' => 'Hello there', 'conversation_id' => $conversation->id]);
    }

    public function test_sending_a_message_broadcasts_message_sent_event(): void
    {
        Event::fake([MessageSent::class]);

        [$user, $token] = $this->actingUser();
        $other = User::factory()->create();
        $conversation = $this->conversationWith($user, $other);

        $this->withHeader('Authorization', "Bearer $token")
            ->postJson("/api/v1/conversations/{$conversation->id}/messages", ['body' => 'Broadcast me']);

        Event::assertDispatched(MessageSent::class);
    }

    public function test_non_participant_cannot_send_a_message(): void
    {
        [, $token] = $this->actingUser();
        $other1 = User::factory()->create();
        $other2 = User::factory()->create();
        $conversation = $this->conversationWith($other1, $other2);

        $this->withHeader('Authorization', "Bearer $token")
            ->postJson("/api/v1/conversations/{$conversation->id}/messages", ['body' => 'Sneaky'])
            ->assertForbidden();
    }

    public function test_message_requires_a_body(): void
    {
        [$user, $token] = $this->actingUser();
        $other = User::factory()->create();
        $conversation = $this->conversationWith($user, $other);

        $this->withHeader('Authorization', "Bearer $token")
            ->postJson("/api/v1/conversations/{$conversation->id}/messages", [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('body');
    }

    public function test_participant_can_list_messages_in_order(): void
    {
        [$user, $token] = $this->actingUser();
        $other = User::factory()->create();
        $conversation = $this->conversationWith($user, $other);

        $first = Message::factory()->create(['conversation_id' => $conversation->id, 'created_at' => now()->subMinutes(5)]);
        $second = Message::factory()->create(['conversation_id' => $conversation->id, 'created_at' => now()]);

        $response = $this->withHeader('Authorization', "Bearer $token")
            ->getJson("/api/v1/conversations/{$conversation->id}/messages");

        $response->assertOk();
        $this->assertSame($first->id, $response->json('data.0.id'));
        $this->assertSame($second->id, $response->json('data.1.id'));
    }

    public function test_non_participant_cannot_list_messages(): void
    {
        [, $token] = $this->actingUser();
        $other1 = User::factory()->create();
        $other2 = User::factory()->create();
        $conversation = $this->conversationWith($other1, $other2);

        $this->withHeader('Authorization', "Bearer $token")
            ->getJson("/api/v1/conversations/{$conversation->id}/messages")
            ->assertForbidden();
    }

    public function test_participant_can_mark_conversation_as_read(): void
    {
        [$user, $token] = $this->actingUser();
        $other = User::factory()->create();
        $conversation = $this->conversationWith($user, $other);

        $this->withHeader('Authorization', "Bearer $token")
            ->postJson("/api/v1/conversations/{$conversation->id}/read")
            ->assertOk();

        $this->assertNotNull(
            $conversation->participants()->where('users.id', $user->id)->first()->pivot->last_read_at
        );
    }
}
