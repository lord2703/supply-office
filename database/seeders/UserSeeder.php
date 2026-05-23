<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@gmail.com'],
            [
                'name'     => 'admin',
                'email'    => 'admin@gmail.com',
                'password' => Hash::make('password'),
                'role'     => 'admin',
                'status'   => 'active',
            ]
        );

        User::updateOrCreate(
            ['email' => 'ppmp@gmail.com'],
            [
                'name'     => 'ppmp',
                'email'    => 'ppmp@gmail.com',
                'password' => Hash::make('password'),
                'role'     => 'ppmp',
                'status'   => 'active',
            ]
        );

        User::updateOrCreate(
            ['email' => 'ccis@gmail.com'],
            [
                'name'     => 'ccis',
                'email'    => 'ccis@gmail.com',
                'password' => Hash::make('password'),
                'role'     => 'ccis',
                'status'   => 'active',
            ]
        );
    }
}