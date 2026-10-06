<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Adds the processing status to purchase_orders.
return new class extends Migration
{
    // Runs the migration.
    public function up(): void
    {
        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->enum('status', ['pending', 'approved', 'processing', 'delivered', 'cancelled'])
                  ->default('pending')->change();
        });
    }

    // Reverses the migration.
    public function down(): void
    {
        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->enum('status', ['pending', 'approved', 'delivered', 'cancelled'])
                  ->default('pending')->change();
        });
    }
};
