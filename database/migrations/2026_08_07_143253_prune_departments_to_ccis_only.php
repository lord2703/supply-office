<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The system serves CCIS exclusively now. This migration:
 *   1. Ensures a single "CCIS" department row exists.
 *   2. Re-points every row in activities / ris / item_requests /
 *      transactions / department_inventories that references some OTHER
 *      department onto that CCIS row, so no data is lost.
 *   3. Deletes every department row except CCIS.
 *
 * Safe to run even if extra departments were never actually used —
 * the reassignment steps simply affect zero rows in that case.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function () {
            // ── 1. Resolve (or create) the one true CCIS department ──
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
                return; // nothing to migrate — already clean
            }

            // ── 2a. Simple re-point: activities, ris, item_requests, transactions ──
            foreach (['activities', 'ris', 'item_requests', 'transactions'] as $table) {
                DB::table($table)
                    ->whereIn('department_id', $otherDeptIds)
                    ->update(['department_id' => $ccisId]);
            }

            // ── 2b. department_inventories needs care: unique(department_id, inventory_item_id).
            // For every stray row, merge its quantity into the CCIS row for the same
            // item (creating it if needed), then drop the stray row.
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

            // ── 3. Drop every department except CCIS ──
            DB::table('departments')->whereIn('id', $otherDeptIds)->delete();
        });
    }

    public function down(): void
    {
        // Irreversible by design — the removed departments' identities
        // (Registrar, Accounting, Finance, CBM, Supply Unit, HR, IT) are not
        // restored. Re-seed manually via DatabaseSeeder if ever needed.
    }
};
