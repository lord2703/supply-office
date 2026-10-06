<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Removes the old ppmp_message column from item_requests.
return new class extends Migration
{
    // Runs the migration.
    public function up(): void
    {
        if (Schema::hasColumn('item_requests', 'ppmp_message')) {
            Schema::table('item_requests', function (Blueprint $table) {
                $table->dropColumn('ppmp_message');
            });
        }
    }

    // Reverses the migration.
    public function down(): void
    {
        Schema::table('item_requests', function (Blueprint $table) {
            $table->text('ppmp_message')->nullable()->after('handled_by');
        });
    }
};
