<?php

namespace Tests\Feature\Api\Admin;

use App\Models\BrandingInfo;
use Tests\TestCase;

class BrandingDataApiControllerTest extends TestCase
{
    public function test_index_requires_authentication(): void
    {
        $this->getJson('/api/admin/get-brand-info')->assertUnauthorized();
    }

    public function test_save_requires_authentication(): void
    {
        $this->postJson('/api/admin/save-brand-info', [])->assertUnauthorized();
    }

    public function test_index_returns_null_when_no_branding_info_exists_yet(): void
    {
        $this->actingAsUserWithPermissions([]);

        $response = $this->getJson('/api/admin/get-brand-info');

        $response->assertOk();
        $this->assertNull($response->json('data'));
    }

    public function test_index_returns_the_singleton_row(): void
    {
        $this->actingAsUserWithPermissions([]);
        BrandingInfo::factory()->create(['name' => 'Ma Boutique']);

        $response = $this->getJson('/api/admin/get-brand-info');

        $response->assertOk();
        $this->assertSame('Ma Boutique', $response->json('data.name'));
    }

    public function test_store_or_update_with_missing_required_fields_returns_500_instead_of_a_validation_error(): void
    {
        // Documents existing behavior: the controller wraps $request->validate() in its own
        // try/catch(Exception), and ValidationException extends Exception, so the validation
        // failure is swallowed and reported as a generic 500 instead of Laravel's normal 422.
        $this->actingAsUserWithPermissions([]);

        $this->postJson('/api/admin/save-brand-info', [])->assertStatus(500);
    }

    public function test_store_or_update_creates_the_row_when_none_exists(): void
    {
        $this->actingAsUserWithPermissions([]);

        $response = $this->postJson('/api/admin/save-brand-info', [
            'name' => 'Ma Boutique',
            'phone' => '90112233',
            'adresse' => 'Lomé',
        ]);

        $response->assertCreated();
        $this->assertSame(1, BrandingInfo::count());
        $this->assertDatabaseHas('branding_infos', ['name' => 'Ma Boutique', 'phone' => '90112233']);
    }

    public function test_store_or_update_updates_the_existing_row_instead_of_creating_a_second_one(): void
    {
        $this->actingAsUserWithPermissions([]);
        BrandingInfo::factory()->create(['name' => 'Old Name', 'phone' => '90112233']);

        $response = $this->postJson('/api/admin/save-brand-info', [
            'name' => 'New Name',
            'phone' => '91223344',
            'adresse' => 'Lomé',
        ]);

        $response->assertOk();
        $this->assertSame(1, BrandingInfo::count());
        $this->assertDatabaseHas('branding_infos', ['name' => 'New Name', 'phone' => '91223344', 'synced' => 0]);
    }
}
