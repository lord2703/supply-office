<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Procurement moved to CCIS — Admin now only reviews. Rejecting a PR/PO
 * stores the reason in review_remarks (shown back to CCIS), and a PO
 * can now end up 'rejected', which the old status enum didn't allow.
 */
return new class extends Migration
{
    public function up(): void
    {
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

        DB::statement("ALTER TABLE purchase_orders MODIFY COLUMN status ENUM('pending','approved','processing','delivered','cancelled','rejected') NOT NULL DEFAULT 'pending'");
    }

    public function down(): void
    {
        DB::table('purchase_orders')->where('status', 'rejected')->update(['status' => 'cancelled']);
        DB::statement("ALTER TABLE purchase_orders MODIFY COLUMN status ENUM('pending','approved','processing','delivered','cancelled') NOT NULL DEFAULT 'pending'");

        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->dropColumn('review_remarks');
        });

        Schema::table('purchase_requests', function (Blueprint $table) {
            $table->dropColumn('review_remarks');
        });
    }
};
