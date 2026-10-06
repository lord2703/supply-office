<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Adds review_remarks (the reason for a rejection) to purchase_requests and
 * purchase_orders, and the 'rejected' status to purchase_orders.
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

        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->enum('status', ['pending', 'approved', 'processing', 'delivered', 'cancelled', 'rejected'])
                  ->default('pending')->change();
        });
    }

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
};
