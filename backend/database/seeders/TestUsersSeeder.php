<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class TestUsersSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $testUsers = [
            ['name' => 'John Doe', 'email' => 'john.doe@example.com'],
            ['name' => 'Jane Smith', 'email' => 'jane.smith@example.com'],
            ['name' => 'Alice Johnson', 'email' => 'alice.johnson@example.com'],
            ['name' => 'Bob Wilson', 'email' => 'bob.wilson@example.com'],
            ['name' => 'Emma Brown', 'email' => 'emma.brown@example.com'],
            ['name' => 'Michael Davis', 'email' => 'michael.davis@example.com'],
            ['name' => 'Sarah Miller', 'email' => 'sarah.miller@example.com'],
            ['name' => 'David Garcia', 'email' => 'david.garcia@example.com'],
            ['name' => 'Lisa Martinez', 'email' => 'lisa.martinez@example.com'],
            ['name' => 'James Anderson', 'email' => 'james.anderson@example.com'],
        ];

        foreach ($testUsers as $userData) {
            User::updateOrCreate(
                ['email' => $userData['email']],
                [
                    'name' => $userData['name'],
                    'password' => Hash::make('password123'), // Same password for all test users
                    'is_admin' => false,
                    'email_verified_at' => now(),
                ]
            );
        }
    }
}
