<?php

namespace Database\Factories;

use App\Models\OrderItem;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

class OrderItemFactory extends Factory
{
    protected $model = OrderItem::class;

    public function definition(): array
    {
        $quantity = $this->faker->numberBetween(1, 5);
        $pricePerUnit = $this->faker->randomFloat(2, 10, 500);
        
        return [
            'order_id' => function() {
                return Order::factory()->create()->order_id;
            },
            'product_id' => Product::factory(),
            'quantity' => $quantity,
            'price_per_unit' => $pricePerUnit,
            'total_price' => $pricePerUnit * $quantity,
        ];
    }

    /**
     * Indicate that the order item has a specific quantity.
     */
    public function quantity(int $quantity)
    {
        return $this->state(function (array $attributes) use ($quantity) {
            return [
                'quantity' => $quantity,
            ];
        });
    }

    /**
     * Indicate that the order item has a specific price.
     */
    public function price(float $price)
    {
        return $this->state(function (array $attributes) use ($price) {
            return [
                'price' => $price,
            ];
        });
    }

    /**
     * Configure the factory for a specific order.
     */
    public function forOrder(Order $order)
    {
        return $this->state(function (array $attributes) use ($order) {
            return [
                'order_id' => $order->id,
            ];
        });
    }

    /**
     * Configure the factory for a specific product.
     */
    public function forProduct(Product $product)
    {
        return $this->state(function (array $attributes) use ($product) {
            return [
                'product_id' => $product->id,
                'price' => $product->price,
            ];
        });
    }
}