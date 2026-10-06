<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Links the procurement chain:
 *   PR (approved) → PO → delivered → IAR (accepted) → RIS (issued) → CCIS confirms receipt
 *
 * - item_requests.legacy_stock_flow: requests handled by the earlier
 *   "approve from stock → mark delivered" flow.
 * - ris.item_request_id / ris.iar_id: the PR and IAR an RIS was raised from.
 * - ris.received_at: when CCIS confirmed receipt (credited to its inventory).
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
        // Slips issued before this migration are marked as received.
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
