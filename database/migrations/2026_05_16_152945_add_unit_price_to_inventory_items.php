<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Adds the unit_price column to inventory_items.
return new class extends Migration {
    // Runs the migration.
    public function up(): void
    {
        Schema::table('inventory_items', function (Blueprint $table) {
            $table->decimal('unit_price', 12, 2)->default(0)->after('reorder_level');
        });
    }

    // Reverses the migration.
    public function down(): void
    {
        Schema::table('inventory_items', function (Blueprint $table) {
            $table->dropColumn('unit_price');
        });
    }
};