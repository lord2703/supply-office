<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Links each purchase order to the item request (Purchase Request) it
 * was raised from, and marks item requests that have a PO.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('item_requests', function (Blueprint $table) {
            $table->boolean('po_generated')->default(false)->after('confirmed_received_at');
        });

        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->foreignId('item_request_id')->nullable()->after('purchase_request_id')
                ->constrained('item_requests')->nullOnDelete();
        });
    }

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
};
