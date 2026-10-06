<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Adds the missing columns to purchase_orders.
return new class extends Migration
{
    // Runs the migration.
    public function up(): void
    {
        Schema::table('purchase_orders', function (Blueprint $table) {
            if (!Schema::hasColumn('purchase_orders', 'delivery_terms'))
                $table->string('delivery_terms')->nullable()->after('remarks');
            if (!Schema::hasColumn('purchase_orders', 'processing_at'))
                $table->timestamp('processing_at')->nullable();
            if (!Schema::hasColumn('purchase_orders', 'delivered_at'))
                $table->timestamp('delivered_at')->nullable();
            if (!Schema::hasColumn('purchase_orders', 'signatory'))
                $table->string('signatory')->nullable();
            if (!Schema::hasColumn('purchase_orders', 'approved_by'))
                $table->unsignedBigInteger('approved_by')->nullable();
            if (!Schema::hasColumn('purchase_orders', 'approved_at'))
                $table->timestamp('approved_at')->nullable();
        });
    }

    // Reverses the migration.
    public function down(): void
    {
        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->dropColumn(array_filter([
                Schema::hasColumn('purchase_orders', 'delivery_terms') ? 'delivery_terms' : null,
                Schema::hasColumn('purchase_orders', 'processing_at')  ? 'processing_at'  : null,
                Schema::hasColumn('purchase_orders', 'delivered_at')   ? 'delivered_at'   : null,
                Schema::hasColumn('purchase_orders', 'signatory')      ? 'signatory'      : null,
                Schema::hasColumn('purchase_orders', 'approved_by')    ? 'approved_by'    : null,
                Schema::hasColumn('purchase_orders', 'approved_at')    ? 'approved_at'    : null,
            ]));
        });
    }
};