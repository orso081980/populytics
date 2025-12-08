<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Delete existing admin user if exists
        User::where('email', 'marco@tech-paw.com')->delete();
        
        // Create admin user with ID 1
        User::create([
            'id' => 1,
            'name' => 'Marco Admin',
            'email' => 'marco@tech-paw.com',
            'password' => Hash::make('18081980marcomaffei'),
            'is_admin' => true,
        ]);
    }
}
