<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Tests\TestCase;

class UpdateUserProfileControllerTest extends TestCase
{
    public function test_requires_authentication(): void
    {
        $this->postJson('/api/update-user-profile', [])->assertUnauthorized();
    }

    public function test_updates_the_authenticated_users_own_profile(): void
    {
        $authUser = $this->actingAsUserWithPermissions([]);

        $response = $this->postJson('/api/update-user-profile', [
            'user_id' => $authUser->id,
            'name' => 'New Name',
            'email' => 'new-email@example.com',
            'phone' => '91112233',
        ]);

        $response->assertOk();
        $this->assertDatabaseHas('users', [
            'id' => $authUser->id,
            'name' => 'New Name',
            'email' => 'new-email@example.com',
            'phone' => '+22891112233',
        ]);
    }

    public function test_ignores_the_submitted_user_id_and_always_updates_the_authenticated_user(): void
    {
        $authUser = $this->actingAsUserWithPermissions([]);
        $otherUser = User::factory()->create();

        $response = $this->postJson('/api/update-user-profile', [
            'user_id' => $otherUser->id,
            'name' => 'Hijacked Name',
            'email' => 'hijack@example.com',
            'phone' => '92223344',
        ]);

        $response->assertOk();
        $this->assertDatabaseHas('users', ['id' => $authUser->id, 'name' => 'Hijacked Name']);
        $this->assertDatabaseMissing('users', ['id' => $otherUser->id, 'name' => 'Hijacked Name']);
    }

    public function test_response_includes_the_updated_user_under_data(): void
    {
        $authUser = $this->actingAsUserWithPermissions([]);

        $response = $this->postJson('/api/update-user-profile', [
            'user_id' => $authUser->id,
            'name' => 'New Name',
            'email' => 'new-email@example.com',
            'phone' => '91112233',
        ]);

        $response->assertOk();
        $this->assertSame($authUser->id, $response->json('data.id'));
        $this->assertSame('New Name', $response->json('data.name'));
    }

    public function test_validates_unique_email(): void
    {
        $authUser = $this->actingAsUserWithPermissions([]);
        User::factory()->create(['email' => 'taken@example.com']);

        $this->postJson('/api/update-user-profile', [
            'user_id' => $authUser->id,
            'email' => 'taken@example.com',
            'phone' => '93334455',
        ])->assertStatus(422)->assertJsonValidationErrors(['email']);
    }
}
