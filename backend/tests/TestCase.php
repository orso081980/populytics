<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

abstract class TestCase extends BaseTestCase
{
    use CreatesApplication, RefreshDatabase;

    /**
     * Create a regular user for testing
     */
    protected function createUser(array $attributes = []): User
    {
        return User::factory()->create($attributes);
    }

    /**
     * Create an admin user for testing
     */
    protected function createAdminUser(array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'is_admin' => true
        ], $attributes));
    }

    /**
     * Authenticate a user for API testing
     */
    protected function actingAsUser(?User $user = null): User
    {
        $user = $user ?: $this->createUser();
        Sanctum::actingAs($user);
        return $user;
    }

    /**
     * Authenticate an admin for API testing
     */
    protected function actingAsAdmin(?User $admin = null): User
    {
        $admin = $admin ?: $this->createAdminUser();
        Sanctum::actingAs($admin);
        return $admin;
    }

    /**
     * Set up the test environment
     */
    protected function setUp(): void
    {
        parent::setUp();
        
        // No need to fresh migrate - RefreshDatabase handles this
    }
}
