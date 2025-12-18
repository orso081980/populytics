<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;

class AdminUserApiTest extends TestCase
{
    public function test_admin_can_view_all_users()
    {
        $admin = $this->actingAsAdmin();
        
        // Create regular users
        User::factory()->count(5)->create();

        $response = $this->getJson('/api/admin/users');

        $response->assertStatus(200)
                 ->assertJsonStructure([
                     'data' => [
                         '*' => ['id', 'name', 'email', 'is_admin', 'created_at']
                     ],
                     'current_page',
                     'per_page',
                     'total'
                 ]);
        
        // Should include the admin user plus 5 created users
        $this->assertGreaterThanOrEqual(6, $response->json('total'));
    }

    public function test_admin_can_view_single_user()
    {
        $admin = $this->actingAsAdmin();
        $user = User::factory()->create(['name' => 'Test User']);

        $response = $this->getJson("/api/admin/user/{$user->id}");

        $response->assertStatus(200)
                 ->assertJsonPath('id', $user->id)
                 ->assertJsonPath('name', 'Test User');
    }

    public function test_admin_can_create_user()
    {
        $admin = $this->actingAsAdmin();

        $userData = [
            'name' => 'New User',
            'email' => 'newuser@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'is_admin' => false
        ];

        $response = $this->postJson('/api/admin/users', $userData);

        $response->assertStatus(201)
                 ->assertJsonPath('user.name', 'New User')
                 ->assertJsonPath('user.email', 'newuser@example.com');

        $this->assertDatabaseHas('users', [
            'email' => 'newuser@example.com',
            'name' => 'New User'
        ]);
    }

    public function test_admin_can_update_user()
    {
        $admin = $this->actingAsAdmin();
        $user = User::factory()->create(['name' => 'Old Name']);

        $updateData = [
            'name' => 'Updated Name',
            'email' => 'updated@example.com'
        ];

        $response = $this->putJson("/api/admin/user/{$user->id}", $updateData);

        $response->assertStatus(200)
                 ->assertJsonPath('user.name', 'Updated Name');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Updated Name'
        ]);
    }

    public function test_admin_can_promote_user_to_admin()
    {
        $admin = $this->actingAsAdmin();
        $user = User::factory()->create(['is_admin' => false]);

        $updateData = [
            'name' => $user->name,
            'email' => $user->email,
            'is_admin' => true
        ];

        $response = $this->putJson("/api/admin/user/{$user->id}", $updateData);

        $response->assertStatus(200)
                 ->assertJsonPath('user.is_admin', true);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'is_admin' => true
        ]);
    }

    public function test_admin_can_delete_user()
    {
        $admin = $this->actingAsAdmin();
        $user = User::factory()->create();

        $response = $this->deleteJson("/api/admin/user/{$user->id}");

        $response->assertStatus(200)
                 ->assertJson(['message' => 'User deleted successfully']);

        $this->assertDatabaseMissing('users', [
            'id' => $user->id
        ]);
    }

    public function test_regular_user_cannot_access_admin_user_endpoints()
    {
        $user = $this->actingAsUser();
        $targetUser = User::factory()->create();

        $response = $this->getJson('/api/admin/users');
        $response->assertStatus(403);

        $response = $this->getJson("/api/admin/user/{$targetUser->id}");
        $response->assertStatus(403);

        $response = $this->postJson('/api/admin/users', ['name' => 'Test']);
        $response->assertStatus(403);

        $response = $this->putJson("/api/admin/user/{$targetUser->id}", ['name' => 'Updated']);
        $response->assertStatus(403);

        $response = $this->deleteJson("/api/admin/user/{$targetUser->id}");
        $response->assertStatus(403);
    }

    public function test_unauthenticated_user_cannot_access_admin_endpoints()
    {
        $user = User::factory()->create();

        $response = $this->getJson('/api/admin/users');
        $response->assertStatus(401);

        $response = $this->postJson('/api/admin/users', ['name' => 'Test']);
        $response->assertStatus(401);
    }

    public function test_cannot_create_user_with_duplicate_email()
    {
        $admin = $this->actingAsAdmin();
        $existingUser = User::factory()->create(['email' => 'existing@example.com']);

        $userData = [
            'name' => 'Another User',
            'email' => 'existing@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123'
        ];

        $response = $this->postJson('/api/admin/users', $userData);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors('email');
    }

    public function test_cannot_update_user_with_invalid_data()
    {
        $admin = $this->actingAsAdmin();
        $user = User::factory()->create();

        $invalidData = [
            'name' => '', // Required
            'email' => 'invalid-email' // Invalid format
        ];

        $response = $this->putJson("/api/admin/user/{$user->id}", $invalidData);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['name', 'email']);
    }

    public function test_admin_can_get_paginated_users()
    {
        $admin = $this->actingAsAdmin();
        User::factory()->count(25)->create();

        $response = $this->getJson('/api/admin/users/2');

        $response->assertStatus(200)
                 ->assertJsonPath('current_page', 2);
    }
}