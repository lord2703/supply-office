<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('item_requests', function (Blueprint $table) {
            // Optional Activity Design the request belongs to.
            $table->foreignId('activity_id')->nullable()->after('department_id')
                  ->constrained('activities')->nullOnDelete();

            // True for an item typed in by CCIS that isn't in the inventory catalog
            // (inventory_item_id is null then).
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