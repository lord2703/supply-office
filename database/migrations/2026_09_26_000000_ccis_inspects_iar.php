<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Adds rejection_reason, redelivery_count and redelivered_at to iars, and
// creates the IAR for delivered POs that don't have one.
return new class extends Migration {
    public function up(): void
    {
        Schema::table('iars', function (Blueprint $table) {
            $table->text('rejection_reason')->nullable()->after('remarks');
            $table->unsignedInteger('redelivery_count')->default(0)->after('rejection_reason');
            $table->timestamp('redelivered_at')->nullable()->after('redelivery_count');
        });

        // Delivered POs without an IAR get one for CCIS to inspect.
        $waiting = DB::table('purchase_orders')
            ->where('status', 'delivered')->where('iar_generated', false)->get();

        foreach ($waiting as $po) {
            DB::table('iars')->insert([
                'purchase_order_id'  => $po->id,
                'item_description'   => $po->item_description,
                'quantity_delivered' => $po->quantity,
                'status'             => 'for_inspection',
                'created_by'         => $po->created_by,
                'created_at'         => $po->delivered_at ?? now(),
                'updated_at'         => now(),
            ]);
            DB::table('purchase_orders')->where('id', $po->id)->update(['iar_generated' => true]);
        }
    }

    public function down(): void
    {
        Schema::table('iars', function (Blueprint $table) {
            $table->dropColumn(['rejection_reason', 'redelivery_count', 'redelivered_at']);
        });
    }
};
