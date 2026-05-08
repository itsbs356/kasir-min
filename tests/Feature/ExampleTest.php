<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A basic test example.
     */
    public function test_dashboard_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
    }

    public function test_checkout_creates_sale_and_reduces_stock(): void
    {
        $category = Category::create([
            'name' => 'Minuman',
            'color' => '#0ea5e9',
            'is_active' => true,
        ]);

        $product = Product::create([
            'category_id' => $category->id,
            'sku' => 'DRK-TST',
            'barcode' => '8999999999999',
            'name' => 'Air Mineral Test',
            'unit' => 'botol',
            'cost_price' => 3000,
            'selling_price' => 5000,
            'stock' => 10,
            'min_stock' => 2,
            'is_active' => true,
        ]);

        $response = $this->post(route('pos.store'), [
            'cart_payload' => json_encode([
                ['id' => $product->id, 'quantity' => 2],
            ]),
            'cashier_name' => 'Kasir Test',
            'payment_method' => 'cash',
            'paid_amount' => 12000,
            'discount' => 0,
            'tax_percent' => 0,
        ]);

        $response->assertRedirect();

        $this->assertDatabaseCount('sales', 1);
        $this->assertDatabaseHas('sale_items', [
            'product_id' => $product->id,
            'quantity' => 2,
            'stock_before' => 10,
            'stock_after' => 8,
        ]);

        $this->assertSame(8, $product->fresh()->stock);
    }

    public function test_report_whatsapp_links_redirect_to_boss_chat(): void
    {
        $this->get(route('reports.sales.whatsapp'))
            ->assertRedirectContains('https://wa.me/6285717421905?text=');

        $this->get(route('reports.stock.whatsapp'))
            ->assertRedirectContains('https://wa.me/6285717421905?text=');
    }
}
