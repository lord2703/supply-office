<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Creates the inventory_items table.
return new class extends Migration {
    // Runs the migration.
    public function up(): void {
        Schema::create('inventory_items', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('category');
            $table->string('unit');
            $table->integer('quantity')->default(0);
            $table->integer('reorder_level')->default(10);
            $table->text('description')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }
    // Reverses the migration.
    public function down(): void { Schema::dropIfExists('inventory_items'); }
};