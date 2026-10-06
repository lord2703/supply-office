<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Keeps only the CCIS department:
 *   1. Makes sure a "CCIS" department row exists.
 *   2. Moves records of any other department (activities, ris,
 *      item_requests, transactions, department_inventories) to CCIS.
 *   3. Deletes every other department.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function () {
            // 1. Find or create the CCIS department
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
                return; // only CCIS exists
            }

            // 2a. Move activities, ris, item_requests and transactions to CCIS
            foreach (['activities', 'ris', 'item_requests', 'transactions'] as $table) {
                DB::table($table)
                    ->whereIn('department_id', $otherDeptIds)
                    ->update(['department_id' => $ccisId]);
            }

            // 2b. department_inventories is unique per (department, item): add each
            // other department's quantity to the CCIS row for the same item, then
            // delete the other row.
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

            // 3. Delete every department except CCIS
            DB::table('departments')->whereIn('id', $otherDeptIds)->delete();
        });
    }

    public function down(): void
    {
        // Not reversible: deleted departments are not restored.
    }
};
