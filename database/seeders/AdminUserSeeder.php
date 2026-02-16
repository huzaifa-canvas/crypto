<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        User::create([
            'first_name' => 'Master',
            'last_name' => 'Admin',
            'email' => 'masteradmin@demo.com',
            'password' => Hash::make('admin.123'),
            'email_verified_at' => now(),
        ]);
    }
}
