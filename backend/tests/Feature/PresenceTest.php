<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PresenceTest extends TestCase
{
    use RefreshDatabase;

    public function test_heartbeat_updates_last_seen_at(): void
    {
        $user = User::factory()->create(['last_seen_at' => null]);
        $token = auth('api')->login($user);

        $this->withHeader('Authorization', "Bearer $token")
            ->postJson('/api/v1/presence/heartbeat')
            ->assertOk();

        $user->refresh();
        $this->assertNotNull($user->last_seen_at);
        $this->assertTrue($user->isOnline());
    }

    public function test_user_is_offline_without_recent_heartbeat(): void
    {
        $user = User::factory()->create(['last_seen_at' => now()->subMinutes(10)]);

        $this->assertFalse($user->isOnline());
    }
}
