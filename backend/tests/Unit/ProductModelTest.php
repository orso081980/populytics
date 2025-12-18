<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Models\Product;
use App\Models\OrderItem;

class ProductModelTest extends TestCase
{
    public function test_product_has_correct_fillable_fields()
    {
        $product = new Product();
        
        $this->assertEquals([
            'name',
            'description', 
            'price',
            'stock',
            'image_url'
        ], $product->getFillable());
    }

    public function test_product_has_order_items_relationship()
    {
        $product = Product::factory()->create();
        $orderItem = OrderItem::factory()->create(['product_id' => $product->id]);

        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Collection::class, $product->orderItems);
        $this->assertTrue($product->orderItems->contains($orderItem));
    }

    public function test_product_price_is_cast_to_decimal()
    {
        $product = Product::factory()->create(['price' => '99.99']);
        
        $this->assertIsNumeric($product->price);
        $this->assertEquals(99.99, $product->price);
    }

    public function test_product_stock_is_integer()
    {
        $product = Product::factory()->create(['stock' => '50']);
        
        $this->assertIsInt($product->stock);
        $this->assertEquals(50, $product->stock);
    }

    public function test_product_can_decrease_stock()
    {
        $product = Product::factory()->create(['stock' => 10]);
        
        // Assuming you have a method to decrease stock
        $product->decrement('stock', 3);
        
        $this->assertEquals(7, $product->fresh()->stock);
    }

    public function test_product_can_increase_stock()
    {
        $product = Product::factory()->create(['stock' => 5]);
        
        $product->increment('stock', 2);
        
        $this->assertEquals(7, $product->fresh()->stock);
    }

    public function test_product_has_timestamps()
    {
        $product = Product::factory()->create();
        
        $this->assertNotNull($product->created_at);
        $this->assertNotNull($product->updated_at);
        $this->assertInstanceOf(\Carbon\Carbon::class, $product->created_at);
        $this->assertInstanceOf(\Carbon\Carbon::class, $product->updated_at);
    }

    public function test_product_name_is_required()
    {
        $this->expectException(\Illuminate\Database\QueryException::class);
        
        Product::create([
            'price' => 99.99,
            'stock' => 10
            // name is missing
        ]);
    }
}