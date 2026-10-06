<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use App\Models\User;

/**
 * Creates the admin and ccis accounts if they don't exist yet (an existing
 * account's password is never reset). The passwords come from
 * SEED_ADMIN_PASSWORD / SEED_CCIS_PASSWORD in .env; without them, "password"
 * is used on a development computer and a random password (printed once)
 * in production.
 */
class UserSeeder extends Seeder
{
    public function run(): void
    {
        $this->account('admin', 'admin@gmail.com', 'admin', env('SEED_ADMIN_PASSWORD'));
        $this->account('ccis', 'ccis@gmail.com', 'ccis', env('SEED_CCIS_PASSWORD'));
    }

    private function account(string $name, string $email, string $role, ?string $password): void
    {
        if (User::where('email', $email)->orWhere('name', $name)->exists()) {
            $this->command?->line("Account \"$name\" already exists — left unchanged.");
            return;
        }

        $random = !$password && app()->isProduction();
        $password = $password ?: ($random ? Str::password(16, symbols: false) : 'password');

        User::create([
            'name'     => $name,
            'email'    => $email,
            'password' => Hash::make($password),
            'role'     => $role,
            'status'   => 'active',
        ]);

        if ($random) {
            $this->command?->warn("Account \"$name\" created with password: $password  (shown only once — change it after signing in)");
        }
    }
}
