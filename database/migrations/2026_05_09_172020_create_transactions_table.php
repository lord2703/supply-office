<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Creates the transactions table.
return new class extends Migration {
    // Runs the migration.
    public function up(): void {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inventory_item_id')->constrained('inventory_items')->cascadeOnDelete();
            $table->foreignId('department_id')->constrained('departments')->cascadeOnDelete();
            $table->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->integer('quantity');
            $table->string('recipient');
            $table->string('remarks')->nullable();
            $table->enum('type', ['stock_out'])->default('stock_out');
            $table->timestamps();
        });
    }
    // Reverses the migration.
    public function down(): void { Schema::dropIfExists('transactions'); }
};