<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthApiControllerTest extends TestCase
{
    public function test_check_new_user_unique_data_route_no_longer_exists(): void
    {
        // Route morte retirée : plus aucun appelant (Laravel ni Flutter),
        // et la méthode contrôleur n'a jamais existé.
        $this->postJson('/api/check-new-user-unique-data', [])->assertNotFound();
    }

    public function test_login_with_phone_succeeds_and_issues_a_token(): void
    {
        $user = User::factory()->create(['phone' => '90112233']);

        $response = $this->postJson('/api/login', [
            'login' => '90112233',
            'password' => 'password',
        ]);

        $response->assertOk();
        $this->assertNotEmpty($response->json('token'));
    }

    public function test_login_with_email_succeeds(): void
    {
        User::factory()->create(['email' => 'jane@example.com']);

        $response = $this->postJson('/api/login', [
            'login' => 'jane@example.com',
            'password' => 'password',
        ]);

        $response->assertOk();
    }

    public function test_login_rejects_wrong_password(): void
    {
        $user = User::factory()->create(['phone' => '90112233']);

        $this->postJson('/api/login', [
            'login' => '90112233',
            'password' => 'wrong-password',
        ])->assertStatus(401);
    }

    public function test_login_rejects_unknown_identifier(): void
    {
        $this->postJson('/api/login', [
            'login' => '90000000',
            'password' => 'password',
        ])->assertStatus(401);
    }

    public function test_get_user_data_requires_authentication(): void
    {
        $this->getJson('/api/get-user-data')->assertUnauthorized();
    }

    public function test_get_user_data_returns_the_authenticated_user(): void
    {
        $user = $this->actingAsUserWithPermissions([]);

        $response = $this->getJson('/api/get-user-data');

        $response->assertOk();
        $this->assertSame($user->id, $response->json('userData.id'));
    }

    public function test_change_password_requires_correct_old_password(): void
    {
        $this->actingAsUserWithPermissions([]);

        $this->postJson('/api/change-password', [
            'old_password' => 'wrong',
            'new_password' => 'newsecret',
        ])->assertStatus(400);
    }

    public function test_change_password_updates_the_hash(): void
    {
        $user = $this->actingAsUserWithPermissions([]);

        $response = $this->postJson('/api/change-password', [
            'old_password' => 'password',
            'new_password' => 'newsecret',
        ]);

        $response->assertOk();
        $this->assertTrue(Hash::check('newsecret', $user->fresh()->password));
    }

    public function test_logout_revokes_the_current_token(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('test')->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")->postJson('/api/logout');

        $response->assertOk();
        $this->assertSame(0, $user->tokens()->count());
    }
}
