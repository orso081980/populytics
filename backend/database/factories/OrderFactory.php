<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class OrderFactory extends Factory
{
    protected $model = Order::class;

    public function definition(): array
    {
        return [
            'order_id' => 'ORD-' . strtoupper($this->faker->unique()->bothify('?????##')),
            'user_id' => User::factory(),
            'total_amount' => $this->faker->randomFloat(2, 50, 1000),
            'status' => 'PENDING',
        ];
    }

    /**
     * Indicate that the order is pending.
     */
    public function pending()
    {
        return $this->state(function (array $attributes) {
            return [
                'status' => 'PENDING',
            ];
        });
    }

    /**
     * Indicate that the order is accepted.
     */
    public function accepted()
    {
        return $this->state(function (array $attributes) {
            return [
                'status' => 'ACCEPTED',
            ];
        });
    }

    /**
     * Indicate that the order is shipped.
     */
    public function shipped()
    {
        return $this->state(function (array $attributes) {
            return [
                'status' => 'SHIPPED',
            ];
        });
    }

    /**
     * Indicate that the order is delivered.
     */
    public function delivered()
    {
        return $this->state(function (array $attributes) {
            return [
                'status' => 'DELIVERED',
            ];
        });
    }

    /**
     * Indicate that the order is cancelled.
     */
    public function cancelled()
    {
        return $this->state(function (array $attributes) {
            return [
                'status' => 'CANCELLED',
            ];
        });
    }

    /**
     * Configure the factory for a specific user.
     */
    public function forUser(User $user)
    {
        return $this->state(function (array $attributes) use ($user) {
            return [
                'user_id' => $user->id,
                'customer_name' => $user->name,
                'customer_email' => $user->email,
            ];
        });
    }
}