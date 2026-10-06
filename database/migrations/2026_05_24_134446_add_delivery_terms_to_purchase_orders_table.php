<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Adds the delivery terms column to purchase_orders.
return new class extends Migration
{
    // Runs the migration.
    public function up(): void
    {
        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->string('delivery_terms')->nullable()->after('remarks');
        });
    }

    // Reverses the migration.
    public function down(): void
    {
        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->dropColumn('delivery_terms');
        });
    }
};