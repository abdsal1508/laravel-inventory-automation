<?php
namespace Tests\Feature;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class OrderTest extends TestCase
{
    use RefreshDatabase;
    protected function setUp(): void
    {
        parent::setUp();
        config(['services.api_token' => 'test-token']);
        $this->withToken('test-token');
    }
    public function test_order_allocates_stock_and_retry_is_idempotent(): void
    {
        Product::create(['sku' => 'BAG-01', 'name' => 'Leather Bag', 'stock' => 5]);
        $payload = ['external_id' => 'EXT-1', 'items' => [['sku' => 'BAG-01', 'quantity' => 2]]];
        $this->postJson('/api/orders', $payload)->assertOk();
        $this->postJson('/api/orders', $payload)->assertOk();
        $this->assertDatabaseHas('products', ['sku' => 'BAG-01', 'stock' => 3]);
        $this->assertDatabaseCount('orders', 1);
    }
    public function test_oversell_is_rejected(): void
    {
        Product::create(['sku' => 'BAG-01', 'name' => 'Leather Bag', 'stock' => 1]);
        $this->postJson('/api/orders', ['external_id' => 'EXT-2', 'items' => [['sku' => 'BAG-01', 'quantity' => 2]]])->assertUnprocessable();
        $this->assertDatabaseHas('products', ['sku' => 'BAG-01', 'stock' => 1]);
    }
}
