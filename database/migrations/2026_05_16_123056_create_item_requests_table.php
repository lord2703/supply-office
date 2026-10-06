<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Creates the item_requests table.
return new class extends Migration {
    // Runs the migration.
    public function up(): void
    {
        Schema::create('item_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('requester_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('inventory_item_id')->nullable()->constrained('inventory_items')->nullOnDelete();
            $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->string('item_description');
            $table->string('category');
            $table->string('unit');
            $table->integer('quantity_requested');
            $table->integer('quantity_approved')->nullable();
            $table->string('purpose');
            $table->date('needed_date')->nullable();
            $table->text('remarks')->nullable();
            $table->enum('status', [
                'pending',
                'reviewing',
                'approved',
                'partial_offered',
                'partial_agreed',
                'disapproved',
                'cancelled',
            ])->default('pending');
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('ppmp_message')->nullable();
            $table->timestamp('handled_at')->nullable();
            $table->timestamps();
        });
    }

    // Reverses the migration.
    public function down(): void { Schema::dropIfExists('item_requests'); }
};
