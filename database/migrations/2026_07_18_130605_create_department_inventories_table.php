<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('department_inventories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('department_id')->constrained('departments')->cascadeOnDelete();
            $table->foreignId('inventory_item_id')->constrained('inventory_items')->cascadeOnDelete();
            $table->integer('quantity')->default(0);
            $table->timestamps();

            // One row per department+item — quantity accumulates as more is issued over time.
            $table->unique(['department_id', 'inventory_item_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('department_inventories');
    }
};