<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Adds the activity link and custom items to item_requests.
return new class extends Migration
{
    // Runs the migration.
    public function up(): void
    {
        Schema::table('item_requests', function (Blueprint $table) {
            $table->foreignId('activity_id')->nullable()->after('department_id')
                  ->constrained('activities')->nullOnDelete();

            $table->boolean('is_custom_item')->default(false)->after('inventory_item_id');
        });
    }

    // Reverses the migration.
    public function down(): void
    {
        Schema::table('item_requests', function (Blueprint $table) {
            $table->dropConstrainedForeignId('activity_id');
            $table->dropColumn('is_custom_item');
        });
    }
};