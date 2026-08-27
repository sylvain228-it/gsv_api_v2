<?php

namespace Tests\Feature\Api\Admin;

use App\Models\BrandingColor;
use Tests\TestCase;

class BrandingColorControllerTest extends TestCase
{
    public function test_index_requires_authentication(): void
    {
        $this->getJson('/api/admin/get-brandcolors')->assertUnauthorized();
    }

    public function test_save_requires_authentication(): void
    {
        $this->postJson('/api/admin/save-brandcolors', [])->assertUnauthorized();
    }

    public function test_index_returns_null_when_no_branding_color_exists_yet(): void
    {
        $this->actingAsUserWithPermissions([]);

        $response = $this->getJson('/api/admin/get-brandcolors');

        $response->assertOk();
        $this->assertNull($response->json('data'));
    }

    public function test_index_returns_the_singleton_row(): void
    {
        $this->actingAsUserWithPermissions([]);
        BrandingColor::factory()->create(['primary_color' => '#123456']);

        $response = $this->getJson('/api/admin/get-brandcolors');

        $response->assertOk();
        $this->assertSame('#123456', $response->json('data.primary_color'));
    }

    public function test_store_or_update_creates_the_row_when_none_exists(): void
    {
        $this->actingAsUserWithPermissions([]);

        $response = $this->postJson('/api/admin/save-brandcolors', [
            'primary_color' => '#ff0000',
            'btn_color' => '#00ff00',
        ]);

        $response->assertCreated();
        $this->assertSame(1, BrandingColor::count());
        $this->assertDatabaseHas('branding_colors', ['primary_color' => '#ff0000', 'btn_color' => '#00ff00']);
    }

    public function test_store_or_update_updates_the_existing_row_instead_of_creating_a_second_one(): void
    {
        $this->actingAsUserWithPermissions([]);
        BrandingColor::factory()->create(['primary_color' => '#000000']);

        $response = $this->postJson('/api/admin/save-brandcolors', ['primary_color' => '#ffffff']);

        $response->assertOk();
        $this->assertSame(1, BrandingColor::count());
        $this->assertDatabaseHas('branding_colors', ['primary_color' => '#ffffff', 'synced' => 0]);
    }
}
