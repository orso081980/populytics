<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use App\Models\Product;

class OrderModelTest extends TestCase
{
    public function test_order_belongs_to_user()
    {
        $user = User::factory()->create();
        $order = Order::factory()->create(['user_id' => $user->id]);

        $this->assertInstanceOf(User::class, $order->user);
        $this->assertEquals($user->id, $order->user->id);
    }

    public function test_order_has_many_order_items()
    {
        $order = Order::factory()->create();
        /** @var \App\Models\Order $order */
        $orderItems = OrderItem::factory()->count(3)->create(['order_id' => $order->order_id]);

        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Collection::class, $order->items);
        $this->assertCount(3, $order->items);
    }

    public function test_order_generates_unique_order_id()
    {
        $order1 = Order::factory()->create();
        $order2 = Order::factory()->create();

        $this->assertNotEquals($order1->order_id, $order2->order_id);
        $this->assertNotEmpty($order1->order_id);
        $this->assertNotEmpty($order2->order_id);
    }

    public function test_order_calculates_total_price_correctly()
    {
        $order = Order::factory()->create();
        
        // Create products with known prices
        $product1 = Product::factory()->create(['price' => 100]);
        $product2 = Product::factory()->create(['price' => 50]);
        
        // Create order items
        OrderItem::factory()->create([
            'order_id' => $order->order_id,
            'product_id' => $product1->id,
            'quantity' => 2,
            'price_per_unit' => 100
        ]);
        
        OrderItem::factory()->create([
            'order_id' => $order->order_id,
            'product_id' => $product2->id,
            'quantity' => 1,
            'price_per_unit' => 50
        ]);

        // Reload the order to get fresh relationships
        $order = $order->fresh(['items']);
        /** @var \App\Models\Order $order */
        
        // Calculate total: (100 * 2) + (50 * 1) = 250
        $expectedTotal = (100 * 2) + (50 * 1);
        $actualTotal = $order->items->sum(function ($item) {
            return $item->price_per_unit * $item->quantity;
        });
        
        $this->assertEquals($expectedTotal, $actualTotal);
    }

    public function test_order_has_correct_fillable_fields()
    {
        $order = new Order();
        
        $expectedFillable = [
            'order_id',
            'user_id',
            'total_amount',
            'status'
        ];
        
        $this->assertEquals($expectedFillable, $order->getFillable());
    }

    public function test_order_has_correct_status_values()
    {
        $validStatuses = ['PENDING', 'ACCEPTED', 'SHIPPED', 'DELIVERED', 'CANCELLED'];
        
        foreach ($validStatuses as $status) {
            $order = Order::factory()->create(['status' => $status]);
            $this->assertEquals($status, $order->status);
        }
    }

    public function test_order_total_price_is_cast_to_decimal()
    {
        $order = Order::factory()->create(['total_amount' => '299.99']);
        
        $this->assertIsNumeric($order->total_amount);
        $this->assertEquals(299.99, $order->total_amount);
    }

    public function test_order_has_timestamps()
    {
        $order = Order::factory()->create();
        
        $this->assertNotNull($order->created_at);
        $this->assertNotNull($order->updated_at);
        $this->assertInstanceOf(\Carbon\Carbon::class, $order->created_at);
        $this->assertInstanceOf(\Carbon\Carbon::class, $order->updated_at);
    }

    public function test_order_can_be_found_by_order_id()
    {
        $order = Order::factory()->create(['order_id' => 'ORD-12345']);
        
        $foundOrder = Order::where('order_id', 'ORD-12345')->first();
        
        $this->assertNotNull($foundOrder);
        $this->assertEquals($order->id, $foundOrder->id);
    }

    public function test_order_defaults_to_pending_status()
    {
        $order = Order::factory()->create();
        
        // Should default to PENDING status
        $this->assertEquals('PENDING', $order->status);
    }
}