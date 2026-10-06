<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Department;

// Fills the database with the starting data.
class DatabaseSeeder extends Seeder
{
    // Adds the admin and ccis accounts and the CCIS department.
    public function run(): void
    {
        $this->call(UserSeeder::class);

        Department::updateOrCreate(
            ['name' => 'CCIS'],
            ['description' => 'College of Computing and Information Sciences']
        );
    }
}
