<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;

class OrderApiTest extends TestCase
{
    public function test_authenticated_user_can_create_order()
    {
        $user = $this->actingAsUser();
        $product = Product::factory()->create(['stock' => 10, 'price' => 100]);

        $orderData = [
            'customer' => [
                'name' => 'John Doe',
                'email' => 'john@example.com',
                'phone' => '123456789',
                'address' => '123 Main St',
                'city' => 'Test City'
            ],
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => 2
                ]
            ],
            'status' => 'ACCEPTED'
        ];

        $response = $this->postJson('/api/orders', $orderData);

        $response->assertStatus(201)
                 ->assertJsonStructure([
                     'message',
                     'order' => ['id', 'order_id', 'user_id', 'items', 'total_amount', 'status']
                 ])
                 ->assertJsonPath('order.status', 'ACCEPTED')
                 ->assertJsonPath('order.total_amount', '200.00');

        // Check stock was decremented
        $product->refresh();
        $this->assertEquals(8, $product->stock);

        // Check order was created
        $this->assertDatabaseHas('orders', [
            'user_id' => $user->id,
            'status' => 'ACCEPTED'
        ]);
    }

    public function test_cannot_create_order_with_insufficient_stock()
    {
        $user = $this->actingAsUser();
        $product = Product::factory()->create(['stock' => 1, 'price' => 100]);

        $orderData = [
            'customer' => [
                'name' => 'John Doe',
                'email' => 'john@example.com'
            ],
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => 5 // More than available
                ]
            ]
        ];

        $response = $this->postJson('/api/orders', $orderData);

        $response->assertStatus(422)
                 ->assertJsonPath('message', 'Insufficient stock for some products');

        // Stock should remain unchanged
        $product->refresh();
        $this->assertEquals(1, $product->stock);
    }

    public function test_authenticated_user_can_view_their_orders()
    {
        $user = $this->actingAsUser();
        
        // Create orders for this user
        Order::factory()->count(3)->create(['user_id' => $user->id]);
        
        // Create orders for other users (should not appear)
        Order::factory()->count(2)->create();

        $response = $this->getJson('/api/orders');

        $response->assertStatus(200)
                 ->assertJsonStructure([
                     'data' => [
                         '*' => ['id', 'order_id', 'user_id', 'status', 'total_amount']
                     ],
                     'current_page',
                     'per_page',
                     'total'
                 ])
                 ->assertJsonCount(3, 'data');
    }

    public function test_authenticated_user_can_view_single_order()
    {
        $user = $this->actingAsUser();
        $order = Order::factory()->create(['user_id' => $user->id]);

        $response = $this->getJson("/api/order/{$order->order_id}");

        $response->assertStatus(200)
                 ->assertJsonPath('id', $order->id)
                 ->assertJsonPath('order_id', $order->order_id);
    }

    public function test_user_cannot_view_others_orders()
    {
        $user = $this->actingAsUser();
        $otherUser = User::factory()->create();
        $otherOrder = Order::factory()->create(['user_id' => $otherUser->id]);

        $response = $this->getJson("/api/order/{$otherOrder->order_id}");

        $response->assertStatus(403);
    }

    public function test_unauthenticated_user_cannot_create_order()
    {
        $orderData = [
            'customer' => ['name' => 'John'],
            'items' => [['product_id' => 1, 'quantity' => 1]]
        ];

        $response = $this->postJson('/api/orders', $orderData);

        $response->assertStatus(401);
    }

    public function test_admin_can_view_all_orders()
    {
        $admin = $this->actingAsAdmin();
        
        // Create orders for different users
        Order::factory()->count(5)->create();

        $response = $this->getJson('/api/admin/orders');

        $response->assertStatus(200)
                 ->assertJsonStructure([
                     'data' => [
                         '*' => ['id', 'order_id', 'user_id', 'status']
                     ]
                 ])
                 ->assertJsonCount(5, 'data');
    }

    public function test_admin_can_update_order_status()
    {
        $admin = $this->actingAsAdmin();
        $order = Order::factory()->create(['status' => 'PENDING']);

        $updateData = [
            'status' => 'PROCESSING'
        ];

        $response = $this->putJson("/api/admin/order/{$order->order_id}", $updateData);

        $response->assertStatus(200)
                 ->assertJsonPath('order.status', 'PROCESSING');

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => 'PROCESSING'
        ]);
    }

    public function test_admin_can_cancel_order_and_restore_stock()
    {
        $admin = $this->actingAsAdmin();
        
        // Create product and order
        $product = Product::factory()->create(['stock' => 5]);
        $order = Order::factory()->create(['status' => 'ACCEPTED']);
        OrderItem::factory()->create([
            'order_id' => $order->order_id,
            'product_id' => $product->id,
            'quantity' => 3
        ]);

        // Stock should be decremented (simulate order creation)
        $product->update(['stock' => 2]);

        $response = $this->deleteJson("/api/admin/order/{$order->order_id}");

        $response->assertStatus(200)
                 ->assertJson(['message' => 'Order deleted successfully and stock restored']);

        // Stock should be restored
        $product->refresh();
        $this->assertEquals(5, $product->stock);

        // Order should be deleted
        $this->assertDatabaseMissing('orders', [
            'order_id' => $order->order_id
        ]);
    }

    public function test_regular_user_cannot_access_admin_order_endpoints()
    {
        $user = $this->actingAsUser();
        $order = Order::factory()->create();

        $response = $this->getJson('/api/admin/orders');
        $response->assertStatus(403);

        $response = $this->putJson("/api/admin/order/{$order->order_id}", ['status' => 'SHIPPED']);
        $response->assertStatus(403);

        $response = $this->deleteJson("/api/admin/order/{$order->order_id}");
        $response->assertStatus(403);
    }
}