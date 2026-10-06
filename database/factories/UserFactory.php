<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

// Makes test users.
class UserFactory extends Factory
{
    protected static ?string $password;

    // Gets the default values of a test user.
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->userName(),
            'email' => fake()->unique()->safeEmail(),
            'password' => static::$password ??= Hash::make('password'),
            'role' => 'ccis',
            'status' => 'active',
            'remember_token' => Str::random(10),
        ];
    }

    // Makes the user an admin.
    public function admin(): static
    {
        return $this->state(fn (array $attributes) => ['role' => 'admin']);
    }
}
