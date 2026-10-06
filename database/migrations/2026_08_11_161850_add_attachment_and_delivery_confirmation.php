<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Adds the PDF columns to activities and the delivery dates to item_requests.
return new class extends Migration
{
    // Runs the migration.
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

    // Reverses the migration.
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
