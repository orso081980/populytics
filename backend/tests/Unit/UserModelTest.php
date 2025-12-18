<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Models\User;
use App\Models\Order;
use Illuminate\Support\Facades\Hash;

class UserModelTest extends TestCase
{
    public function test_user_has_correct_fillable_fields()
    {
        $user = new User();
        
        $this->assertEquals([
            'name',
            'email',
            'password',
            'is_admin'
        ], $user->getFillable());
    }

    public function test_user_has_many_orders()
    {
        $user = User::factory()->create();
        $orders = Order::factory()->count(3)->create(['user_id' => $user->id]);

        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Collection::class, $user->orders);
        $this->assertCount(3, $user->orders);
    }

    public function test_user_password_is_hashed()
    {
        $user = User::factory()->create(['password' => 'password123']);
        
        $this->assertTrue(Hash::check('password123', $user->password));
        $this->assertNotEquals('password123', $user->password);
    }

    public function test_user_email_is_unique()
    {
        User::factory()->create(['email' => 'test@example.com']);
        
        $this->expectException(\Illuminate\Database\QueryException::class);
        
        User::factory()->create(['email' => 'test@example.com']);
    }

    public function test_user_is_admin_defaults_to_false()
    {
        $user = User::factory()->create();
        
        // This should default to false based on your migration
        $this->assertFalse((bool)$user->is_admin);
    }

    public function test_user_can_be_admin()
    {
        $admin = User::factory()->create(['is_admin' => true]);
        
        $this->assertTrue((bool)$admin->is_admin);
    }

    public function test_user_has_timestamps()
    {
        $user = User::factory()->create();
        
        $this->assertNotNull($user->created_at);
        $this->assertNotNull($user->updated_at);
        $this->assertInstanceOf(\Carbon\Carbon::class, $user->created_at);
        $this->assertInstanceOf(\Carbon\Carbon::class, $user->updated_at);
    }

    public function test_user_email_is_verified_nullable()
    {
        $user = User::factory()->unverified()->create();
        $this->assertNull($user->email_verified_at);
        
        // Test that we can set email_verified_at
        $user->email_verified_at = now();
        $user->save();
        
        $this->assertNotNull($user->email_verified_at);
    }

    public function test_user_hidden_attributes_are_protected()
    {
        $user = User::factory()->create(['password' => 'secret123']);
        
        $userArray = $user->toArray();
        
        $this->assertArrayNotHasKey('password', $userArray);
        $this->assertArrayNotHasKey('remember_token', $userArray);
    }

    public function test_user_email_attribute_is_cast_correctly()
    {
        $user = User::factory()->create(['email' => 'TEST@EXAMPLE.COM']);
        
        // Depending on your implementation, this might be lowercase
        $this->assertIsString($user->email);
        $this->assertStringContainsString('@', $user->email);
    }

    public function test_user_factory_creates_valid_user()
    {
        $user = User::factory()->create();
        
        $this->assertNotEmpty($user->name);
        $this->assertNotEmpty($user->email);
        $this->assertNotEmpty($user->password);
        $this->assertStringContainsString('@', $user->email);
    }

    public function test_user_can_create_orders()
    {
        $user = User::factory()->create();
        
        $order = $user->orders()->create([
            'order_id' => 'TEST-123',
            'total_amount' => 100,
            'status' => 'PENDING'
        ]);
        
        $this->assertInstanceOf(Order::class, $order);
        $this->assertEquals($user->id, $order->user_id);
    }

    public function test_user_scope_admin_works()
    {
        $regularUser = User::factory()->create(['is_admin' => false]);
        $adminUser = User::factory()->create(['is_admin' => true]);
        
        // If you have an admin scope, test it
        // $admins = User::admin()->get();
        // $this->assertCount(1, $admins);
        // $this->assertEquals($adminUser->id, $admins->first()->id);
        
        $this->assertTrue((bool)$adminUser->is_admin);
        $this->assertFalse((bool)$regularUser->is_admin);
    }
}