<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use App\Models\Department;
use App\Models\InventoryItem;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // ── Users ────────────────────────────────────
        User::updateOrCreate(['email' => 'admin@supply-office.com'], [
            'name' => 'Supply Officer', 'password' => Hash::make('admin1234'),
            'role' => 'admin', 'status' => 'active',
        ]);
        User::updateOrCreate(['email' => 'ppmp@supply-office.com'], [
            'name' => 'PPMP Personnel', 'password' => Hash::make('ppmp1234'),
            'role' => 'ppmp', 'status' => 'active',
        ]);

        // ── Departments ───────────────────────────────
        $depts = [
            ['name' => 'Registrar',   'description' => 'Registrar Office'],
            ['name' => 'Accounting',  'description' => 'Accounting Office'],
            ['name' => 'Finance',     'description' => 'Finance Office'],
            ['name' => 'CCIS',        'description' => 'College of Computing and Information Sciences'],
            ['name' => 'CBM',         'description' => 'College of Business Management'],
            ['name' => 'Supply Unit', 'description' => 'Supply Management Unit'],
            ['name' => 'HR',          'description' => 'Human Resources'],
            ['name' => 'IT',          'description' => 'Information Technology Office'],
        ];
        foreach ($depts as $d) Department::updateOrCreate(['name' => $d['name']], $d);

        // ── Inventory Items ───────────────────────────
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