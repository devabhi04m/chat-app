<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserLookupTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_look_up_others_by_email(): void
    {
        $user = User::factory()->create();
        $token = auth('api')->login($user);
        $target = User::factory()->create(['email' => 'target@example.com']);

        $response = $this->withHeader('Authorization', "Bearer $token")
            ->getJson('/api/v1/users?emails=target@example.com');

        $response->assertOk();
        $this->assertCount(1, $response->json('data'));
        $this->assertSame($target->id, $response->json('data.0.id'));
    }

    public function test_lookup_excludes_the_requesting_user(): void
    {
        $user = User::factory()->create(['email' => 'me@example.com']);
        $token = auth('api')->login($user);

        $response = $this->withHeader('Authorization', "Bearer $token")
            ->getJson('/api/v1/users?emails=me@example.com');

        $response->assertOk();
        $this->assertCount(0, $response->json('data'));
    }
}
