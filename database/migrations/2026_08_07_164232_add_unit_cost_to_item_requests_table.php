<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Adds unit_cost to item_requests so an Activity's total budget can be
 * computed as unit cost × quantity, as on the PPMP form.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('item_requests', function (Blueprint $table) {
            $table->decimal('unit_cost', 12, 2)->nullable()->default(0)->after('quantity_approved');
        });
    }

    public function down(): void
    {
        Schema::table('item_requests', function (Blueprint $table) {
            $table->dropColumn('unit_cost');
        });
    }
};
