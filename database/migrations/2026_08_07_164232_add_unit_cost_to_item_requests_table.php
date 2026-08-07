<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The PPMP Excel has an "Item Name / Qty / Unit / Unit Cost" block per line,
 * with unit cost × qty producing that item's total budget. `item_requests`
 * already has item_description/quantity_requested/unit — this adds the
 * missing unit_cost so an Activity's total estimated budget can be computed
 * the same way the Excel does.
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
