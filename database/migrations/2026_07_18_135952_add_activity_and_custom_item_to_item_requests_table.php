<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('item_requests', function (Blueprint $table) {
            // Nullable — a standalone request (today's behavior) still works
            // exactly as before with no Activity attached.
            $table->foreignId('activity_id')->nullable()->after('department_id')
                  ->constrained('activities')->nullOnDelete();

            // Lets CCIS request an item that isn't in the InventoryItem catalog
            // yet — inventory_item_id stays null in that case, and this flag
            // distinguishes "typed fresh" from "picked from catalog" for the
            // admin side (which may want to review/add it to the catalog).
            $table->boolean('is_custom_item')->default(false)->after('inventory_item_id');
        });
    }

    public function down(): void
    {
        Schema::table('item_requests', function (Blueprint $table) {
            $table->dropConstrainedForeignId('activity_id');
            $table->dropColumn('is_custom_item');
        });
    }
};