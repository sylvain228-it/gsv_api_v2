<?php

namespace Tests\Feature\Api\Admin;

use App\Models\Category;
use App\Models\Famille;
use App\Models\Produit;
use Tests\TestCase;

class CategoryApiControllerTest extends TestCase
{
    public function test_index_requires_authentication(): void
    {
        $this->getJson('/api/admin/category')->assertUnauthorized();
    }

    public function test_index_requires_permission(): void
    {
        $this->actingAsUserWithPermissions([]);

        $this->getJson('/api/admin/category')->assertForbidden();
    }

    public function test_index_returns_only_non_deleted_categories_with_famille_eager_loaded(): void
    {
        $this->actingAsUserWithPermissions(['categories.view']);

        Category::factory()->count(3)->create();
        Category::factory()->create(['is_deleted' => 1]);

        $response = $this->assertQueryCountLessThan(6, function () {
            return $this->getJson('/api/admin/category');
        });

        $response->assertOk();
        $this->assertCount(3, $response->json('data'));
    }

    public function test_store_creates_category(): void
    {
        $user = $this->actingAsUserWithPermissions(['categories.create']);
        $famille = Famille::factory()->create();

        $response = $this->postJson('/api/admin/category', [
            'name' => 'Sodas',
            'description' => 'Catégorie des sodas',
            'famille_id' => $famille->id,
            'user_id' => $user->id,
        ]);

        $response->assertCreated();
        $this->assertDatabaseHas('categories', ['name' => 'Sodas', 'famille_id' => $famille->id]);
    }

    public function test_store_is_idempotent_when_retried_with_same_saved_code(): void
    {
        $user = $this->actingAsUserWithPermissions(['categories.create']);
        $famille = Famille::factory()->create();
        $payload = [
            'name' => 'Sodas',
            'famille_id' => $famille->id,
            'user_id' => $user->id,
            'saved_code' => 'client_offline_ref_1',
        ];

        $first = $this->postJson('/api/admin/category', $payload);
        $first->assertCreated();
        $second = $this->postJson('/api/admin/category', $payload);
        $second->assertCreated();

        $this->assertSame($first->json('data.id'), $second->json('data.id'));
        $this->assertSame(1, Category::where('saved_code', 'client_offline_ref_1')->count());
    }

    public function test_store_validates_famille_and_user_existence(): void
    {
        $this->actingAsUserWithPermissions(['categories.create']);

        $this->postJson('/api/admin/category', [
            'name' => 'Sodas',
            'famille_id' => 999999,
            'user_id' => 999999,
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['famille_id', 'user_id']);
    }

    public function test_update_modifies_category(): void
    {
        $user = $this->actingAsUserWithPermissions(['categories.edit']);
        $famille = Famille::factory()->create();
        $category = Category::factory()->create(['name' => 'Old']);

        $response = $this->putJson("/api/admin/category/{$category->id}", [
            'name' => 'New',
            'famille_id' => $famille->id,
            'user_id' => $user->id,
        ]);

        $response->assertOk();
        $this->assertDatabaseHas('categories', ['id' => $category->id, 'name' => 'New']);
    }

    public function test_update_returns_404_for_missing_category(): void
    {
        $user = $this->actingAsUserWithPermissions(['categories.edit']);
        $famille = Famille::factory()->create();

        $this->putJson('/api/admin/category/999999', [
            'name' => 'New',
            'famille_id' => $famille->id,
            'user_id' => $user->id,
        ])->assertNotFound();
    }

    public function test_update_returns_409_on_version_conflict(): void
    {
        $user = $this->actingAsUserWithPermissions(['categories.edit']);
        $famille = Famille::factory()->create();
        $category = Category::factory()->create(['name' => 'Old', 'version' => 1]);
        $category->update(['name' => 'Changed elsewhere', 'version' => 2]);

        $response = $this->putJson("/api/admin/category/{$category->id}", [
            'name' => 'My local edit',
            'famille_id' => $famille->id,
            'user_id' => $user->id,
            'base_version' => 1,
        ]);

        $response->assertStatus(409);
        $this->assertSame('version_conflict', $response->json('code'));
        $this->assertDatabaseHas('categories', ['id' => $category->id, 'name' => 'Changed elsewhere']);
    }

    public function test_update_succeeds_when_base_version_matches(): void
    {
        $user = $this->actingAsUserWithPermissions(['categories.edit']);
        $famille = Famille::factory()->create();
        $category = Category::factory()->create(['name' => 'Old', 'version' => 1]);

        $response = $this->putJson("/api/admin/category/{$category->id}", [
            'name' => 'My local edit',
            'famille_id' => $famille->id,
            'user_id' => $user->id,
            'base_version' => 1,
        ]);

        $response->assertOk();
        $this->assertDatabaseHas('categories', ['id' => $category->id, 'name' => 'My local edit', 'version' => 2]);
    }

    public function test_destroy_soft_deletes_category(): void
    {
        $this->actingAsUserWithPermissions(['categories.delete']);
        $category = Category::factory()->create();

        $this->deleteJson("/api/admin/category/{$category->id}")->assertOk();

        $this->assertDatabaseHas('categories', ['id' => $category->id, 'is_deleted' => 1]);
    }

    public function test_destroy_is_blocked_when_category_has_produits(): void
    {
        $this->actingAsUserWithPermissions(['categories.delete']);
        $category = Category::factory()->create();
        Produit::factory()->create(['category_id' => $category->id]);

        $response = $this->deleteJson("/api/admin/category/{$category->id}");

        $response->assertStatus(409);
        $this->assertDatabaseHas('categories', ['id' => $category->id, 'is_deleted' => 0]);
    }
}
