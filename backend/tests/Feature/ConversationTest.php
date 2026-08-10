<?php

namespace Tests\Feature;

use App\Models\Conversation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ConversationTest extends TestCase
{
    use RefreshDatabase;

    private function actingUser(): array
    {
        $user = User::factory()->create();
        $token = auth('api')->login($user);

        return [$user, $token];
    }

    public function test_user_can_start_a_conversation(): void
    {
        [, $token] = $this->actingUser();
        $other = User::factory()->create();

        $response = $this->withHeader('Authorization', "Bearer $token")
            ->postJson('/api/v1/conversations', ['participant_ids' => [$other->id]]);

        $response->assertCreated();
        $this->assertCount(2, $response->json('data.participants'));
    }

    public function test_conversation_with_more_than_two_participants_is_a_group(): void
    {
        [, $token] = $this->actingUser();
        $others = User::factory()->count(2)->create();

        $response = $this->withHeader('Authorization', "Bearer $token")
            ->postJson('/api/v1/conversations', [
                'name' => 'Team chat',
                'participant_ids' => $others->pluck('id')->all(),
            ]);

        $response->assertCreated()->assertJsonPath('data.is_group', true);
    }

    public function test_user_sees_only_their_own_conversations(): void
    {
        [$user, $token] = $this->actingUser();
        $other1 = User::factory()->create();
        $other2 = User::factory()->create();

        $myConvo = Conversation::factory()->create();
        $myConvo->participants()->attach([$user->id, $other1->id]);

        $notMyConvo = Conversation::factory()->create();
        $notMyConvo->participants()->attach([$other1->id, $other2->id]);

        $response = $this->withHeader('Authorization', "Bearer $token")->getJson('/api/v1/conversations');

        $response->assertOk();
        $this->assertCount(1, $response->json('data'));
    }

    public function test_user_cannot_view_a_conversation_they_are_not_part_of(): void
    {
        [, $token] = $this->actingUser();
        $other1 = User::factory()->create();
        $other2 = User::factory()->create();

        $conversation = Conversation::factory()->create();
        $conversation->participants()->attach([$other1->id, $other2->id]);

        $this->withHeader('Authorization', "Bearer $token")
            ->getJson("/api/v1/conversations/{$conversation->id}")
            ->assertForbidden();
    }

    public function test_participant_can_view_the_conversation(): void
    {
        [$user, $token] = $this->actingUser();
        $other = User::factory()->create();

        $conversation = Conversation::factory()->create();
        $conversation->participants()->attach([$user->id, $other->id]);

        $this->withHeader('Authorization', "Bearer $token")
            ->getJson("/api/v1/conversations/{$conversation->id}")
            ->assertOk();
    }
}
