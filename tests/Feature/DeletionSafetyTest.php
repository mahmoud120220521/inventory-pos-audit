<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeletionSafetyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->actingAs(User::where('email', 'admin@test.com')->firstOrFail());
    }

    public function test_a_user_with_orders_cannot_be_force_deleted(): void
    {
        $cashier = User::where('email', 'cashier@test.com')->firstOrFail();
        $product = Product::where('quantity', '>', 0)->firstOrFail();
        $this->actingAs($cashier)->postJson(route('orders.store'), [
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
            'payment_method' => 'cash',
            'paid_amount' => 100000,
        ])->assertCreated();
        $orders = Order::count();

        $this->actingAs(User::where('email', 'admin@test.com')->firstOrFail())
            ->deleteJson(route('users.destroy', $cashier->id))
            ->assertJson(['status' => false]);

        $this->assertNotNull($cashier->fresh());
        $this->assertSame($orders, Order::count());
    }

    public function test_a_sold_product_and_its_category_cannot_be_force_deleted(): void
    {
        $line = OrderDetail::firstOrFail();
        $product = Product::findOrFail($line->product_id);
        $lines = OrderDetail::count();

        $response = $this->delete(route('products.destroy', $product->id));
        $this->assertFalse(json_decode($response->getContent())->status);

        $response = $this->delete(route('categories.destroy', $product->category_id));
        $this->assertFalse(json_decode($response->getContent())->status);

        $this->assertNotNull($product->fresh());
        $this->assertNotNull(Category::find($product->category_id));
        $this->assertSame($lines, OrderDetail::count());
    }

    public function test_the_database_itself_rejects_deleting_a_category_with_products(): void
    {
        $category = Category::has('products')->firstOrFail();

        $this->expectException(QueryException::class);

        $category->forceDelete();
    }
}
