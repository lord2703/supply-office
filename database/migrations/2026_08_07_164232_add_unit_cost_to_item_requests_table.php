<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Adds the unit_cost column to item_requests.
return new class extends Migration
{
    // Runs the migration.
    public function up(): void
    {
        Schema::table('item_requests', function (Blueprint $table) {
            $table->decimal('unit_cost', 12, 2)->nullable()->default(0)->after('quantity_approved');
        });
    }

    // Reverses the migration.
    public function down(): void
    {
        Schema::table('item_requests', function (Blueprint $table) {
            $table->dropColumn('unit_cost');
        });
    }
};
