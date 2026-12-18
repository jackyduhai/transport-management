<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::create([
            'username' => 'admin',
            'email' => 'admin@wesell.com',
            'password' => Hash::make('admin123'),
            'role' => 'admin',
            'is_active' => true,
            'permissions' => ['*'],
        ]);

        User::create([
            'username' => 'operator',
            'email' => 'operator@wesell.com',
            'password' => Hash::make('operator123'),
            'role' => 'operator',
            'is_active' => true,
            'permissions' => ['customers.*', 'products.*', 'orders.*', 'quotations.*'],
        ]);

        User::create([
            'username' => 'viewer',
            'email' => 'viewer@wesell.com',
            'password' => Hash::make('viewer123'),
            'role' => 'viewer',
            'is_active' => true,
            'permissions' => ['customers.view', 'products.view', 'orders.view', 'quotations.view'],
        ]);
    }
}
