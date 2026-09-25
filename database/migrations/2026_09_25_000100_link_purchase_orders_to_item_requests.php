<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * CCIS's item requests (the "CCIS Requests" / "My Requests" pages) ARE
 * the Purchase Request now — the separate purchase_requests flow on the
 * Procurement page was a duplicate. A PO is raised from whichever part
 * of a request the Supply Office couldn't fill from stock, so the PO
 * links back to the item request instead.
 *
 * purchase_requests / purchase_orders.purchase_request_id are left in
 * place (not dropped) so existing records aren't lost.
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
