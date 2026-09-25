<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Every Purchase Request now runs the full chain:
 *   PR (approved) → PO → delivered → IAR (accepted) → RIS (issued) → CCIS confirms receipt
 *
 * - item_requests.legacy_stock_flow: requests the Supply Office had already
 *   handled under the old "approve/partial from stock → mark delivered"
 *   flow. They keep working the old way so nothing in progress gets stuck.
 * - ris.item_request_id / ris.iar_id: a RIS raised from an accepted IAR,
 *   tying the issue back to the PR it fulfils.
 * - ris.received_at: CCIS confirms physical receipt of issued items (this
 *   is when they're credited to the department's own inventory).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('item_requests', function (Blueprint $table) {
            $table->boolean('legacy_stock_flow')->default(false)->after('po_generated');
        });
        DB::table('item_requests')->where('status', '!=', 'pending')->update(['legacy_stock_flow' => true]);

        Schema::table('ris', function (Blueprint $table) {
            $table->foreignId('item_request_id')->nullable()->after('department_id')
                ->constrained('item_requests')->nullOnDelete();
            $table->foreignId('iar_id')->nullable()->after('item_request_id')
                ->constrained('iars')->nullOnDelete();
            $table->timestamp('received_at')->nullable()->after('issued_at');
        });
        // Already-issued slips were credited at issue time under the old flow.
        DB::table('ris')->where('status', 'issued')->update(['received_at' => DB::raw('issued_at')]);
    }

    public function down(): void
    {
        Schema::table('ris', function (Blueprint $table) {
            $table->dropForeign(['item_request_id']);
            $table->dropForeign(['iar_id']);
            $table->dropColumn(['item_request_id', 'iar_id', 'received_at']);
        });

        Schema::table('item_requests', function (Blueprint $table) {
            $table->dropColumn('legacy_stock_flow');
        });
    }
};
