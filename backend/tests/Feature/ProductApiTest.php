<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Product;
use App\Models\User;

class ProductApiTest extends TestCase
{
    public function test_can_get_products_list()
    {
        Product::factory()->count(15)->create();

        $response = $this->getJson('/api/products');

        $response->assertStatus(200)
                 ->assertJsonStructure([
                     'data' => [
                         '*' => ['id', 'name', 'description', 'price', 'stock', 'image_url']
                     ],
                     'current_page',
                     'per_page',
                     'total'
                 ]);
    }

    public function test_can_get_paginated_products()
    {
        Product::factory()->count(25)->create();

        $response = $this->getJson('/api/products/2');

        $response->assertStatus(200)
                 ->assertJsonPath('current_page', 2);
    }

    public function test_can_get_single_product()
    {
        $product = Product::factory()->create([
            'name' => 'Test Product',
            'price' => 99.99
        ]);

        $response = $this->getJson("/api/product/{$product->id}");

        $response->assertStatus(200)
                 ->assertJsonPath('id', $product->id)
                 ->assertJsonPath('name', 'Test Product')
                 ->assertJsonPath('price', '99.99');
    }

    public function test_returns_404_for_nonexistent_product()
    {
        $response = $this->getJson('/api/product/999');

        $response->assertStatus(404);
    }

    public function test_admin_can_create_product()
    {
        $this->actingAsAdmin();

        $productData = [
            'name' => 'New Product',
            'description' => 'A great product',
            'price' => 149.99,
            'stock' => 50,
            'image' => 'product.jpg'
        ];

        $response = $this->postJson('/api/admin/products', $productData);

        $response->assertStatus(201)
                 ->assertJsonPath('product.name', 'New Product')
                 ->assertJsonPath('product.price', '149.99');

        $this->assertDatabaseHas('products', [
            'name' => 'New Product',
            'price' => 149.99
        ]);
    }

    public function test_admin_can_update_product()
    {
        $this->actingAsAdmin();
        $product = Product::factory()->create(['name' => 'Old Name']);

        $updateData = [
            'name' => 'Updated Product Name',
            'description' => $product->description,
            'price' => $product->price,
            'stock' => $product->stock
        ];

        $response = $this->putJson("/api/admin/product/{$product->id}", $updateData);

        $response->assertStatus(200)
                 ->assertJsonPath('product.name', 'Updated Product Name');

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'name' => 'Updated Product Name'
        ]);
    }

    public function test_admin_can_delete_product()
    {
        $this->actingAsAdmin();
        $product = Product::factory()->create();

        $response = $this->deleteJson("/api/admin/product/{$product->id}");

        $response->assertStatus(200)
                 ->assertJson(['message' => 'Product deleted successfully.']);

        $this->assertDatabaseMissing('products', [
            'id' => $product->id
        ]);
    }

    public function test_regular_user_cannot_create_product()
    {
        $this->actingAsUser();

        $productData = [
            'name' => 'Unauthorized Product',
            'price' => 99.99
        ];

        $response = $this->postJson('/api/admin/products', $productData);

        $response->assertStatus(403);
    }

    public function test_unauthenticated_user_cannot_create_product()
    {
        $productData = [
            'name' => 'Unauthorized Product',
            'price' => 99.99
        ];

        $response = $this->postJson('/api/admin/products', $productData);

        $response->assertStatus(401);
    }

    public function test_cannot_create_product_with_invalid_data()
    {
        $this->actingAsAdmin();

        $invalidData = [
            'name' => '', // Required
            'price' => -10, // Must be positive
            'stock' => -5 // Must be positive
        ];

        $response = $this->postJson('/api/admin/products', $invalidData);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['name', 'price', 'stock']);
    }
}