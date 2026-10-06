<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Adds the review remarks and the rejected PO status.
return new class extends Migration
{
    // Runs the migration.
    public function up(): void
    {
        if ($this->ranUnderOldName()) {
            return;
        }

        Schema::table('purchase_requests', function (Blueprint $table) {
            if (!Schema::hasColumn('purchase_requests', 'review_remarks')) {
                $table->text('review_remarks')->nullable()->after('remarks');
            }
        });

        Schema::table('purchase_orders', function (Blueprint $table) {
            if (!Schema::hasColumn('purchase_orders', 'review_remarks')) {
                $table->text('review_remarks')->nullable()->after('remarks');
            }
        });

        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->enum('status', ['pending', 'approved', 'processing', 'delivered', 'cancelled', 'rejected'])
                  ->default('pending')->change();
        });
    }

    // Reverses the migration.
    public function down(): void
    {
        DB::table('purchase_orders')->where('status', 'rejected')->update(['status' => 'cancelled']);
        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->enum('status', ['pending', 'approved', 'processing', 'delivered', 'cancelled'])
                  ->default('pending')->change();
        });

        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->dropColumn('review_remarks');
        });

        Schema::table('purchase_requests', function (Blueprint $table) {
            $table->dropColumn('review_remarks');
        });
    }

    // Removes the record of this migration under its old file name, and returns true if it was there.
    private function ranUnderOldName(): bool
    {
        return DB::table(config('database.migrations.table', 'migrations'))->where('migration', '2026_09_25_000000_add_review_remarks_and_po_rejected_status')->delete() > 0;
    }
};
