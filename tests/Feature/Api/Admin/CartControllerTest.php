<?php

namespace Tests\Feature\Api\Admin;

use App\Models\Cart;
use Tests\TestCase;

class CartControllerTest extends TestCase
{
    public function test_index_requires_authentication(): void
    {
        $this->getJson('/api/admin/cart')->assertUnauthorized();
    }

    public function test_index_returns_non_deleted_carts_for_any_authenticated_user(): void
    {
        $this->actingAsUserWithPermissions([]);
        Cart::factory()->count(2)->create();
        Cart::factory()->create(['is_deleted' => 1]);

        $response = $this->getJson('/api/admin/cart');

        $response->assertOk();
        $this->assertCount(2, $response->json('data'));
    }

    public function test_store_creates_cart(): void
    {
        $user = $this->actingAsUserWithPermissions([]);

        $response = $this->postJson('/api/admin/cart', [
            'user_id' => $user->id,
            'content' => json_encode([['produit_id' => 1, 'quantity' => 2]]),
            'pay_type' => 'cash',
        ]);

        $response->assertCreated();
        $this->assertDatabaseHas('carts', ['user_id' => $user->id]);
    }

    public function test_update_modifies_cart(): void
    {
        $user = $this->actingAsUserWithPermissions([]);
        $cart = Cart::factory()->create(['user_id' => $user->id, 'pay_type' => 'cash']);

        $response = $this->putJson("/api/admin/cart/{$cart->id}", [
            'user_id' => $user->id,
            'content' => json_encode([]),
            'pay_type' => 'credit',
        ]);

        $response->assertOk();
        $this->assertDatabaseHas('carts', ['id' => $cart->id, 'pay_type' => 'credit']);
    }

    public function test_update_resets_synced_flag(): void
    {
        $user = $this->actingAsUserWithPermissions([]);
        $cart = Cart::factory()->create(['user_id' => $user->id, 'pay_type' => 'cash', 'synced' => 1]);

        $response = $this->putJson("/api/admin/cart/{$cart->id}", [
            'user_id' => $user->id,
            'content' => json_encode([]),
            'pay_type' => 'credit',
        ]);

        $response->assertOk();
        $this->assertDatabaseHas('carts', ['id' => $cart->id, 'synced' => 0]);
    }

    public function test_store_is_idempotent_when_retried_with_same_saved_code(): void
    {
        $user = $this->actingAsUserWithPermissions([]);
        $payload = [
            'user_id' => $user->id,
            'content' => json_encode([['produit_id' => 1, 'quantity' => 2]]),
            'pay_type' => 'cash',
            'saved_code' => 'cart_offline_ref_1',
        ];

        $first = $this->postJson('/api/admin/cart', $payload);
        $first->assertCreated();
        $second = $this->postJson('/api/admin/cart', $payload);
        $second->assertCreated();

        $this->assertSame(1, Cart::where('saved_code', 'cart_offline_ref_1')->count());
    }

    public function test_destroy_soft_deletes_cart(): void
    {
        $this->actingAsUserWithPermissions([]);
        $cart = Cart::factory()->create();

        $this->deleteJson("/api/admin/cart/{$cart->id}")->assertOk();

        $this->assertDatabaseHas('carts', ['id' => $cart->id, 'is_deleted' => 1]);
    }
}
