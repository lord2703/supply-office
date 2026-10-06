<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Adds the rejection and redelivery columns to iars.
return new class extends Migration {
    // Runs the migration.
    public function up(): void
    {
        if ($this->ranUnderOldName()) {
            return;
        }

        Schema::table('iars', function (Blueprint $table) {
            $table->text('rejection_reason')->nullable()->after('remarks');
            $table->unsignedInteger('redelivery_count')->default(0)->after('rejection_reason');
            $table->timestamp('redelivered_at')->nullable()->after('redelivery_count');
        });

        $waiting = DB::table('purchase_orders')
            ->where('status', 'delivered')->where('iar_generated', false)->get();

        foreach ($waiting as $po) {
            DB::table('iars')->insert([
                'purchase_order_id'  => $po->id,
                'item_description'   => $po->item_description,
                'quantity_delivered' => $po->quantity,
                'status'             => 'for_inspection',
                'created_by'         => $po->created_by,
                'created_at'         => $po->delivered_at ?? now(),
                'updated_at'         => now(),
            ]);
            DB::table('purchase_orders')->where('id', $po->id)->update(['iar_generated' => true]);
        }
    }

    // Reverses the migration.
    public function down(): void
    {
        Schema::table('iars', function (Blueprint $table) {
            $table->dropColumn(['rejection_reason', 'redelivery_count', 'redelivered_at']);
        });
    }

    // Removes the record of this migration under its old file name, and returns true if it was there.
    private function ranUnderOldName(): bool
    {
        return DB::table(config('database.migrations.table', 'migrations'))->where('migration', '2026_09_26_000000_ccis_inspects_iar')->delete() > 0;
    }
};
