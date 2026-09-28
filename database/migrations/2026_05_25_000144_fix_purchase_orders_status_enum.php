<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Schema ->change() instead of raw ALTER ... MODIFY so this also runs on
// SQLite (the test database); on MySQL it produces the same statement.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->enum('status', ['pending', 'approved', 'processing', 'delivered', 'cancelled'])
                  ->default('pending')->change();
        });
    }

    public function down(): void
    {
        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->enum('status', ['pending', 'approved', 'delivered', 'cancelled'])
                  ->default('pending')->change();
        });
    }
};
