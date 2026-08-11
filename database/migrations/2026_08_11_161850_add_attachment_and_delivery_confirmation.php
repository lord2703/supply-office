<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Two independent changes bundled together:
 *
 * 1. Activity Design becomes a required PDF attachment (the department's
 *    own existing PPMP format) instead of a form filled out in the system.
 *    The old structured PPMP columns (object_of_expenditure,
 *    mode_of_procurement, etc.) are NOT dropped — they're just no longer
 *    written to by the UI. Leaving them in place avoids a destructive
 *    migration and costs nothing (a few unused nullable columns).
 *
 * 2. Delivery confirmation: admin marks an approved item as delivered,
 *    CCIS (the department secretary) confirms actual receipt. Two
 *    timestamps capture this — when null, that stage hasn't happened yet.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('activities', function (Blueprint $table) {
            $table->string('attachment_path')->nullable()->after('description');
            $table->string('attachment_original_name')->nullable()->after('attachment_path');
        });

        Schema::table('item_requests', function (Blueprint $table) {
            $table->timestamp('delivered_at')->nullable()->after('handled_at');
            $table->foreignId('delivered_by')->nullable()->after('delivered_at')
                ->constrained('users')->nullOnDelete();
            $table->timestamp('confirmed_received_at')->nullable()->after('delivered_by');
        });
    }

    public function down(): void
    {
        Schema::table('activities', function (Blueprint $table) {
            $table->dropColumn(['attachment_path', 'attachment_original_name']);
        });

        Schema::table('item_requests', function (Blueprint $table) {
            $table->dropForeign(['delivered_by']);
            $table->dropColumn(['delivered_at', 'delivered_by', 'confirmed_received_at']);
        });
    }
};
