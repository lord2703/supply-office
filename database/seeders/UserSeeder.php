<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // Admin / Supply Officer
        User::updateOrCreate(
            ['email' => 'admin@supply-office.com'],
            [
                'name'     => 'Supply Officer',
                'email'    => 'admin@supply-office.com',
                'password' => Hash::make('admin1234'),
                'role'     => 'admin',
                'status'   => 'active',
            ]
        );

        // PPMP User
        User::updateOrCreate(
            ['email' => 'ppmp@supply-office.com'],
            [
                'name'     => 'PPMP Personnel',
                'email'    => 'ppmp@supply-office.com',
                'password' => Hash::make('ppmp1234'),
                'role'     => 'ppmp',
                'status'   => 'active',
            ]
        );
    }
}