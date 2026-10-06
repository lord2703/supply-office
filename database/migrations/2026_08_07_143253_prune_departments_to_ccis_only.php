<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Keeps only the CCIS department and moves the other records to it.
return new class extends Migration
{
    // Runs the migration.
    public function up(): void
    {
        DB::transaction(function () {
            $ccis = DB::table('departments')->where('name', 'CCIS')->first();

            if (!$ccis) {
                $ccisId = DB::table('departments')->insertGetId([
                    'name'        => 'CCIS',
                    'description' => 'College of Computing and Information Sciences',
                    'created_at'  => now(),
                    'updated_at'  => now(),
                ]);
            } else {
                $ccisId = $ccis->id;
            }

            $otherDeptIds = DB::table('departments')
                ->where('id', '!=', $ccisId)
                ->pluck('id');

            if ($otherDeptIds->isEmpty()) {
                return;
            }

            foreach (['activities', 'ris', 'item_requests', 'transactions'] as $table) {
                DB::table($table)
                    ->whereIn('department_id', $otherDeptIds)
                    ->update(['department_id' => $ccisId]);
            }

            $strayRows = DB::table('department_inventories')
                ->whereIn('department_id', $otherDeptIds)
                ->get();

            foreach ($strayRows as $row) {
                $ccisRow = DB::table('department_inventories')
                    ->where('department_id', $ccisId)
                    ->where('inventory_item_id', $row->inventory_item_id)
                    ->first();

                if ($ccisRow) {
                    DB::table('department_inventories')
                        ->where('id', $ccisRow->id)
                        ->update([
                            'quantity'   => $ccisRow->quantity + $row->quantity,
                            'updated_at' => now(),
                        ]);
                    DB::table('department_inventories')->where('id', $row->id)->delete();
                } else {
                    DB::table('department_inventories')
                        ->where('id', $row->id)
                        ->update(['department_id' => $ccisId]);
                }
            }

            DB::table('departments')->whereIn('id', $otherDeptIds)->delete();
        });
    }

    // Reverses the migration.
    public function down(): void
    {
    }
};
