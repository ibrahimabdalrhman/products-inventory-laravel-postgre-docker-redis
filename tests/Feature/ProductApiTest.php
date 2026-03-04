<?php

namespace Tests\Feature;

use App\Events\LowStockDetected;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class ProductApiTest extends TestCase
{
    use RefreshDatabase;

    # ─── Test 1: List products with pagination ───────────────────────

    public function test_can_list_products_with_pagination(): void
    {
        Product::factory()->count(15)->create();

        $response = $this->getJson('/api/products');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data',
                'pagination' => [
                    'per_page',
                    'next_cursor',
                    'next_page_url',
                    'path',
                ],
            ])
            ->assertJson(['success' => true]);

        $this->assertCount(10, $response->json('data')); // default limit = 10
    }

    # ─── Test 2: Create a product with validation ────────────────────

    public function test_can_create_product_with_valid_data(): void
    {
        $payload = [
            'sku'                 => 'TEST-SKU-001',
            'name'                => 'Test Product',
            'description'         => 'A test product description',
            'price'               => 29.99,
            'stock_quantity'      => 100,
            'low_stock_threshold' => 10,
            'status'              => 'active',
        ];

        $response = $this->postJson('/api/products', $payload);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'data' => [
                    'sku'            => 'TEST-SKU-001',
                    'name'           => 'Test Product',
                    'stock_quantity' => 100,
                    'status'         => 'active',
                ],
            ]);

        $this->assertDatabaseHas('products', ['sku' => 'TEST-SKU-001']);
    }

    # ─── Test 3: Validation rejects invalid data ─────────────────────

    public function test_create_product_fails_with_invalid_data(): void
    {
        $response = $this->postJson('/api/products', []);

        $response->assertStatus(422)
            ->assertJson(['success' => false])
            ->assertJsonValidationErrors(['sku', 'name', 'price', 'stock_quantity']);
    }

    # ─── Test 4: Show a single product ───────────────────────────────

    public function test_can_show_single_product(): void
    {
        $product = Product::factory()->create([
            'sku'  => 'SHOW-TEST',
            'name' => 'Visible Product',
        ]);

        $response = $this->getJson("/api/products/{$product->id}");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'id'   => $product->id,
                    'sku'  => 'SHOW-TEST',
                    'name' => 'Visible Product',
                ],
            ]);
    }

    # ─── Test 5: Show returns 404 for missing product ────────────────

    public function test_show_returns_404_for_nonexistent_product(): void
    {
        $response = $this->getJson('/api/products/non-existent-uuid');

        $response->assertStatus(404)
            ->assertJson([
                'success' => false,
                'meta'    => 'Product not found',
            ]);
    }

    # ─── Test 6: Update a product ────────────────────────────────────

    public function test_can_update_product(): void
    {
        $product = Product::factory()->create(['price' => 10.00]);

        $response = $this->putJson("/api/products/{$product->id}", [
            'price' => 25.50,
            'name'  => 'Updated Name',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'name'  => 'Updated Name',
                    'price' => '25.50',
                ],
            ]);

        $this->assertDatabaseHas('products', [
            'id'    => $product->id,
            'name'  => 'Updated Name',
            'price' => 25.50,
        ]);
    }

    # ─── Test 7: Soft delete a product ───────────────────────────────

    public function test_can_soft_delete_product(): void
    {
        $product = Product::factory()->create();

        $response = $this->deleteJson("/api/products/{$product->id}");

        $response->assertStatus(200)
            ->assertJson(['success' => true]);

        $this->assertSoftDeleted('products', ['id' => $product->id]);
    }

    # ─── Test 8: Increment stock ─────────────────────────────────────

    public function test_can_increment_stock(): void
    {
        $product = Product::factory()->create(['stock_quantity' => 50]);

        $response = $this->postJson("/api/products/{$product->id}/stock", [
            'type'     => 'increment',
            'quantity' => 20,
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data'    => ['stock_quantity' => 70],
            ]);
    }

    # ─── Test 9: Decrement stock prevents over-selling ───────────────

    public function test_decrement_fails_when_insufficient_stock(): void
    {
        $product = Product::factory()->create(['stock_quantity' => 5]);

        $response = $this->postJson("/api/products/{$product->id}/stock", [
            'type'     => 'decrement',
            'quantity' => 10,
        ]);

        $response->assertStatus(422);

        # Stock should remain unchanged
        $this->assertDatabaseHas('products', [
            'id'             => $product->id,
            'stock_quantity' => 5,
        ]);
    }

    # ─── Test 10: Low stock event fires when threshold breached ──────

    public function test_low_stock_event_fires_when_threshold_breached(): void
    {
        Event::fake([LowStockDetected::class]);

        $product = Product::factory()->create([
            'stock_quantity'      => 15,
            'low_stock_threshold' => 10,
        ]);

        $this->postJson("/api/products/{$product->id}/stock", [
            'type'     => 'decrement',
            'quantity' => 10,
        ]);

        Event::assertDispatched(LowStockDetected::class, function ($event) use ($product) {
            return $event->product->id === $product->id;
        });
    }

    # ─── Test 11: Low stock endpoint ─────────────────────────────────

    public function test_low_stock_endpoint_returns_correct_products(): void
    {
        # Create products with stock below threshold
        Product::factory()->count(3)->lowStock()->create();

        # Create products with stock above threshold
        Product::factory()->count(5)->create([
            'stock_quantity'      => 100,
            'low_stock_threshold' => 10,
        ]);

        $response = $this->getJson('/api/products/low-stock');

        $response->assertStatus(200)
            ->assertJson(['success' => true]);

        $this->assertCount(3, $response->json('data'));
    }

    # ─── Test 12: Duplicate SKU rejected ─────────────────────────────

    public function test_duplicate_sku_is_rejected(): void
    {
        Product::factory()->create(['sku' => 'UNIQUE-SKU']);

        $response = $this->postJson('/api/products', [
            'sku'            => 'UNIQUE-SKU',
            'name'           => 'Duplicate',
            'price'          => 10,
            'stock_quantity' => 5,
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['sku']);
    }
}
