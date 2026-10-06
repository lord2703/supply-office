<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Department;
use App\Models\InventoryItem;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Users (see UserSeeder for where the passwords come from)
        $this->call(UserSeeder::class);

        // The CCIS department (the only department in the system)
        Department::updateOrCreate(
            ['name' => 'CCIS'],
            ['description' => 'College of Computing and Information Sciences']
        );

        // Inventory items
        $items = [
            ['name' => 'A4 Bond Paper',    'category' => 'Stationery',  'unit' => 'reams', 'quantity' => 100, 'reorder_level' => 20],
            ['name' => 'Ballpen (Blue)',    'category' => 'Stationery',  'unit' => 'pcs',   'quantity' => 200, 'reorder_level' => 50],
            ['name' => 'Marker (Black)',    'category' => 'Stationery',  'unit' => 'pcs',   'quantity' => 10,  'reorder_level' => 15],
            ['name' => 'Stapler',           'category' => 'Stationery',  'unit' => 'pcs',   'quantity' => 40,  'reorder_level' => 5],
            ['name' => 'Office Chair',      'category' => 'Furniture',   'unit' => 'units', 'quantity' => 100, 'reorder_level' => 10],
            ['name' => 'Office Desk',       'category' => 'Furniture',   'unit' => 'units', 'quantity' => 0,   'reorder_level' => 5],
            ['name' => 'Cleaning Material', 'category' => 'Cleaning',    'unit' => 'packs', 'quantity' => 180, 'reorder_level' => 20],
            ['name' => 'Printer Ink',       'category' => 'Electronics', 'unit' => 'pcs',   'quantity' => 120, 'reorder_level' => 10],
        ];
        foreach ($items as $item) InventoryItem::updateOrCreate(['name' => $item['name']], $item);
    }
}