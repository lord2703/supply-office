<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

// Links each PO to its Purchase Request.
return new class extends Migration
{
    // Runs the migration.
    public function up(): void
    {
        if ($this->ranUnderOldName()) {
            return;
        }

        Schema::table('item_requests', function (Blueprint $table) {
            $table->boolean('po_generated')->default(false)->after('confirmed_received_at');
        });

        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->foreignId('item_request_id')->nullable()->after('purchase_request_id')
                ->constrained('item_requests')->nullOnDelete();
        });
    }

    // Reverses the migration.
    public function down(): void
    {
        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->dropForeign(['item_request_id']);
            $table->dropColumn('item_request_id');
        });

        Schema::table('item_requests', function (Blueprint $table) {
            $table->dropColumn('po_generated');
        });
    }

    // Removes the record of this migration under its old file name, and returns true if it was there.
    private function ranUnderOldName(): bool
    {
        return DB::table(config('database.migrations.table', 'migrations'))->where('migration', '2026_09_25_000100_link_purchase_orders_to_item_requests')->delete() > 0;
    }
};
