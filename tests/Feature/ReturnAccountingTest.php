<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\SaleReturn;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReturnAccountingTest extends TestCase
{
    use RefreshDatabase;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->actingAs(User::where('email', 'admin@test.com')->firstOrFail());
        $this->product = Product::where('quantity', '>=', 5)->firstOrFail();
        $this->product->update(['quantity' => 10, 'sale_price' => 100]);
    }

    private function sell(int $quantity, float $discount = 0): Order
    {
        $id = $this->postJson(route('orders.store'), [
            'items' => [['product_id' => $this->product->id, 'quantity' => $quantity]],
            'discount' => $discount,
            'payment_method' => 'cash',
            'paid_amount' => 100000,
        ])->assertCreated()->json('order.id');

        return Order::findOrFail($id);
    }

    private function returnUnits(Order $order, int $quantity, array $extra = [])
    {
        return $this->post(route('returns.store'), $extra + [
            'order_id' => $order->id,
            'product_id' => $this->product->id,
            'quantity' => $quantity,
            'restock' => 1,
        ]);
    }

    public function test_cancelling_after_a_return_does_not_restock_the_units_twice(): void
    {
        $order = $this->sell(3);
        $this->returnUnits($order, 2)->assertSessionHasNoErrors();

        $this->patchJson(route('orders.cancel', $order->id))->assertJson(['status' => true]);

        $this->assertSame(10, $this->product->fresh()->quantity);

        $this->deleteJson(route('returns.destroy', SaleReturn::where('order_id', $order->id)->value('id')));
        $this->assertSame(10, $this->product->fresh()->quantity);
    }

    public function test_deleting_an_order_after_a_return_restores_stock_once(): void
    {
        $order = $this->sell(3);
        $this->returnUnits($order, 1)->assertSessionHasNoErrors();

        $this->deleteJson(route('orders.destroy', $order->id))->assertJson(['status' => true]);

        $this->assertSame(10, $this->product->fresh()->quantity);
    }

    public function test_a_refund_cannot_exceed_what_was_paid(): void
    {
        $order = $this->sell(2, 50);

        $this->returnUnits($order, 1, ['return_price' => 100])->assertSessionHasErrors('return_price');
        $this->returnUnits($order, 1)->assertSessionHasNoErrors();

        $saleReturn = SaleReturn::where('order_id', $order->id)->firstOrFail();
        $this->assertEquals(75, $saleReturn->return_price);

        $this->put(route('returns.update', $saleReturn->id), ['return_price' => 999999])
            ->assertSessionHasErrors('return_price');
        $this->assertEquals(75, $saleReturn->fresh()->return_price);
    }
}
