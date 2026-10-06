<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Creates the department_inventories table.
return new class extends Migration
{
    // Runs the migration.
    public function up(): void
    {
        Schema::create('department_inventories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('department_id')->constrained('departments')->cascadeOnDelete();
            $table->foreignId('inventory_item_id')->constrained('inventory_items')->cascadeOnDelete();
            $table->integer('quantity')->default(0);
            $table->timestamps();

            $table->unique(['department_id', 'inventory_item_id']);
        });
    }

    // Reverses the migration.
    public function down(): void
    {
        Schema::dropIfExists('department_inventories');
    }
};