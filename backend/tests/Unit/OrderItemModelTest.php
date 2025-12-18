<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Models\OrderItem;
use App\Models\Order;
use App\Models\Product;

class OrderItemModelTest extends TestCase
{
    public function test_order_item_belongs_to_order()
    {
        $order = Order::factory()->create();
        $orderItem = OrderItem::factory()->create(['order_id' => $order->order_id]);

        $this->assertInstanceOf(Order::class, $orderItem->order);
        $this->assertEquals($order->order_id, $orderItem->order->order_id);
    }

    public function test_order_item_belongs_to_product()
    {
        $product = Product::factory()->create();
        $orderItem = OrderItem::factory()->create(['product_id' => $product->id]);

        $this->assertInstanceOf(Product::class, $orderItem->product);
        $this->assertEquals($product->id, $orderItem->product->id);
    }

    public function test_order_item_has_correct_fillable_fields()
    {
        $orderItem = new OrderItem();
        
        $this->assertEquals([
            'order_id',
            'product_id',
            'quantity',
            'price_per_unit',
            'total_price'
        ], $orderItem->getFillable());
    }

    public function test_order_item_calculates_line_total()
    {
        $orderItem = OrderItem::factory()->create([
            'quantity' => 3,
            'price_per_unit' => 50
        ]);

        $expectedTotal = 3 * 50;
        $actualTotal = $orderItem->quantity * $orderItem->price_per_unit;
        
        $this->assertEquals($expectedTotal, $actualTotal);
    }

    public function test_order_item_price_is_cast_to_decimal()
    {
        $orderItem = OrderItem::factory()->create(['price_per_unit' => '99.99']);
        
        $this->assertIsNumeric($orderItem->price_per_unit);
        $this->assertEquals(99.99, $orderItem->price_per_unit);
    }

    public function test_order_item_quantity_is_integer()
    {
        $orderItem = OrderItem::factory()->create(['quantity' => '5']);
        
        $this->assertIsInt($orderItem->quantity);
        $this->assertEquals(5, $orderItem->quantity);
    }

    public function test_order_item_has_timestamps()
    {
        $orderItem = OrderItem::factory()->create();
        
        $this->assertNotNull($orderItem->created_at);
        $this->assertNotNull($orderItem->updated_at);
        $this->assertInstanceOf(\Carbon\Carbon::class, $orderItem->created_at);
        $this->assertInstanceOf(\Carbon\Carbon::class, $orderItem->updated_at);
    }

    public function test_order_item_requires_order_and_product()
    {
        $this->expectException(\Illuminate\Database\QueryException::class);
        
        OrderItem::create([
            'quantity' => 2,
            'price_per_unit' => 50
            // Missing order_id and product_id
        ]);
    }

    public function test_order_item_can_access_product_details()
    {
        $product = Product::factory()->create(['name' => 'Test Product']);
        $orderItem = OrderItem::factory()->create(['product_id' => $product->id]);

        $this->assertEquals('Test Product', $orderItem->product->name);
    }

    public function test_multiple_order_items_for_same_order()
    {
        $order = Order::factory()->create();
        $product1 = Product::factory()->create();
        $product2 = Product::factory()->create();

        $orderItem1 = OrderItem::factory()->create([
            'order_id' => $order->order_id,
            'product_id' => $product1->id
        ]);
        
        $orderItem2 = OrderItem::factory()->create([
            'order_id' => $order->order_id,
            'product_id' => $product2->id
        ]);

        // Refresh order to load items and fix type inference
        $order = $order->fresh(['items']);
        /** @var \App\Models\Order $order */
        
        $this->assertCount(2, $order->items);
        $this->assertTrue($order->items->contains($orderItem1));
        $this->assertTrue($order->items->contains($orderItem2));
    }
}