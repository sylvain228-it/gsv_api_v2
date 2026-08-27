<?php

namespace Tests\Feature\Api\Admin;

use App\Models\Produit;
use App\Models\Sale;
use Tests\TestCase;

class AdminDashoardControllerTest extends TestCase
{
    public function test_dashboard_requires_authentication(): void
    {
        $this->getJson('/api/admin/dashboard')->assertUnauthorized();
    }

    public function test_dashboard_returns_aggregated_stock_and_sales_counts(): void
    {
        $this->actingAsUserWithPermissions([]);
        Produit::factory()->create(['stock' => 0]);
        Produit::factory()->create(['stock' => 2, 'seuil' => 5]);
        Sale::factory()->create(['status' => 'pending', 'paid' => 500, 'total_amount' => 1000]);

        $response = $this->getJson('/api/admin/dashboard');

        $response->assertOk();
        $this->assertSame(2, $response->json('data.total_products'));
        $this->assertSame(1, $response->json('data.out_of_stock_products'));
        $this->assertSame(2, $response->json('data.low_stock_products'));
        $this->assertSame(1, $response->json('data.pending_orders_count'));
        $this->assertSame(500, $response->json('data.total_revenue'));
    }

    public function test_total_amount_sale_periodly_defaults_to_today_when_no_keyword(): void
    {
        $this->actingAsUserWithPermissions([]);
        Sale::factory()->create(['date' => now(), 'paid' => 700]);
        Sale::factory()->create(['date' => now()->subDays(10), 'paid' => 300]);

        $response = $this->getJson('/api/admin/total-amount-sale-periodly');

        $response->assertOk();
        $this->assertSame(700, $response->json('total_amount'));
    }

    public function test_top10_best_selling_requires_authentication(): void
    {
        $this->getJson('/api/admin/produits-top10-best-selling')->assertUnauthorized();
    }
}
