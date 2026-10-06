<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Adds the classification column to purchase_requests.
return new class extends Migration {
    // Runs the migration.
    public function up(): void
    {
        Schema::table('purchase_requests', function (Blueprint $table) {
            $table->string('classification')
                  ->nullable()
                  ->after('category')
                  ->comment('Expendable, Semi-Expendable, Non-Expendable');
        });
    }

    // Reverses the migration.
    public function down(): void
    {
        Schema::table('purchase_requests', function (Blueprint $table) {
            $table->dropColumn('classification');
        });
    }
};