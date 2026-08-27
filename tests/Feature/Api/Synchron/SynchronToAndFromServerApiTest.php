<?php

namespace Tests\Feature\Api\Synchron;

use App\Models\Category;
use App\Models\Famille;
use App\Models\Produit;
use App\Models\Supplyer;
use Tests\TestCase;

class SynchronToAndFromServerApiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['services.sync.secret_key' => 'test-secret']);
    }

    public function test_synchron_to_server_requires_model_data_and_secret_key(): void
    {
        $this->postJson('/api/synchron-to-server', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['model', 'data', 'secret_key']);
    }

    public function test_synchron_to_server_rejects_wrong_secret_key(): void
    {
        $response = $this->postJson('/api/synchron-to-server', [
            'model' => json_encode(Famille::class),
            'data' => json_encode([]),
            'secret_key' => 'wrong-secret',
        ]);

        $response->assertStatus(401);
    }

    public function test_synchron_to_server_rejects_a_non_whitelisted_model(): void
    {
        $response = $this->postJson('/api/synchron-to-server', [
            'model' => json_encode('App\\Models\\NotAModel'),
            'data' => json_encode([['saved_code' => 'x', 'name' => 'Test', 'color' => '#000']]),
            'secret_key' => 'test-secret',
        ]);

        $response->assertStatus(400);
    }

    public function test_synchron_to_server_creates_a_new_row_by_saved_code(): void
    {
        $response = $this->postJson('/api/synchron-to-server', [
            'model' => json_encode(Famille::class),
            'data' => json_encode([[
                'saved_code' => 'fam_remote_1',
                'name' => 'Remote Famille',
                'color' => '#ff00ff',
                'is_deleted' => 0,
            ]]),
            'secret_key' => 'test-secret',
        ]);

        $response->assertOk();
        $this->assertTrue($response->json('success'));
        $this->assertDatabaseHas('familles', ['saved_code' => 'fam_remote_1', 'name' => 'Remote Famille', 'synced' => 1]);
    }

    public function test_synchron_to_server_is_idempotent_for_the_same_saved_code(): void
    {
        $payload = fn () => [
            'model' => json_encode(Famille::class),
            'data' => json_encode([[
                'saved_code' => 'fam_remote_2',
                'name' => 'Remote Famille',
                'color' => '#ff00ff',
                'is_deleted' => 0,
            ]]),
            'secret_key' => 'test-secret',
        ];

        $this->postJson('/api/synchron-to-server', $payload())->assertOk();
        $this->postJson('/api/synchron-to-server', $payload())->assertOk();

        $this->assertSame(1, Famille::where('saved_code', 'fam_remote_2')->count());
    }

    public function test_synchron_to_server_deletes_rows_flagged_is_deleted(): void
    {
        Famille::factory()->create(['saved_code' => 'fam_remote_3']);

        $response = $this->postJson('/api/synchron-to-server', [
            'model' => json_encode(Famille::class),
            'data' => json_encode([[
                'saved_code' => 'fam_remote_3',
                'name' => 'Remote Famille',
                'color' => '#ff00ff',
                'is_deleted' => 1,
            ]]),
            'secret_key' => 'test-secret',
        ]);

        $response->assertOk();
        $this->assertDatabaseMissing('familles', ['saved_code' => 'fam_remote_3']);
    }

    public function test_synchron_to_server_resolves_relation_by_saved_code(): void
    {
        $famille = Famille::factory()->create();
        $category = Category::factory()->create(['famille_id' => $famille->id]);
        $supplyer = Supplyer::factory()->create();

        $response = $this->postJson('/api/synchron-to-server', [
            'model' => json_encode(Produit::class),
            'data' => json_encode([[
                'saved_code' => 'prod_remote_1',
                'name' => 'Produit Distant',
                'price' => 500,
                'stock' => 0,
                'famille_saved_code' => $famille->saved_code,
                'category_saved_code' => $category->saved_code,
                'supplyer_saved_code' => $supplyer->saved_code,
                'is_deleted' => 0,
            ]]),
            'secret_key' => 'test-secret',
        ]);

        $response->assertOk();
        $this->assertDatabaseHas('produits', ['saved_code' => 'prod_remote_1', 'famille_id' => $famille->id]);
    }

    public function test_synchron_from_server_requires_secret_key_and_model(): void
    {
        $this->postJson('/api/synchron-from-server', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['model', 'secret_key']);
    }

    public function test_synchron_from_server_returns_only_unsynced_records(): void
    {
        Famille::factory()->create(['synced' => 1]);
        $unsynced = Famille::factory()->create(['synced' => 0]);

        $response = $this->postJson('/api/synchron-from-server', [
            'model' => json_encode(Famille::class),
            'secret_key' => 'test-secret',
        ]);

        $response->assertOk();
        $data = $response->json('data');
        $this->assertCount(1, $data);
        $this->assertSame($unsynced->saved_code, $data[0]['saved_code']);
    }

    public function test_synchron_from_server_appends_relation_saved_codes(): void
    {
        $famille = Famille::factory()->create();
        $category = Category::factory()->create(['famille_id' => $famille->id, 'synced' => 0]);

        $response = $this->postJson('/api/synchron-from-server', [
            'model' => json_encode(Category::class),
            'secret_key' => 'test-secret',
        ]);

        $response->assertOk();
        $this->assertSame($famille->saved_code, $response->json('data.0.famille_saved_code'));
    }

    public function test_synchron_from_server_clamps_limit_to_500(): void
    {
        $response = $this->postJson('/api/synchron-from-server', [
            'model' => json_encode(Famille::class),
            'secret_key' => 'test-secret',
            'limit' => 501,
        ]);

        $response->assertStatus(422)->assertJsonValidationErrors(['limit']);
    }

    public function test_mark_data_as_synced_sets_synced_flag_and_purges_deleted_rows(): void
    {
        $keep = Famille::factory()->create(['synced' => 0, 'is_deleted' => 0]);
        $purge = Famille::factory()->create(['synced' => 0, 'is_deleted' => 1]);

        $response = $this->postJson('/api/mark-data-as-synced', [
            'model' => json_encode(Famille::class),
            'ids' => json_encode([$keep->id, $purge->id]),
            'secret_key' => 'test-secret',
        ]);

        $response->assertOk();
        $this->assertDatabaseHas('familles', ['id' => $keep->id, 'synced' => 1]);
        $this->assertDatabaseMissing('familles', ['id' => $purge->id]);
    }

    public function test_mark_data_as_synced_requires_secret_key(): void
    {
        $famille = Famille::factory()->create();

        $response = $this->postJson('/api/mark-data-as-synced', [
            'model' => json_encode(Famille::class),
            'ids' => json_encode([$famille->id]),
            'secret_key' => 'wrong',
        ]);

        $response->assertStatus(401);
    }
}
