<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Creates the iars table.
return new class extends Migration {
    // Runs the migration.
    public function up(): void {
        Schema::create('iars', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_order_id')->nullable()->constrained('purchase_orders')->nullOnDelete();
            $table->foreignId('supplier_id')->nullable()->constrained('suppliers')->nullOnDelete();
            $table->string('item_description');
            $table->integer('quantity_delivered');
            $table->integer('quantity_accepted')->nullable();
            $table->enum('delivery_type', ['complete','partial'])->default('complete');
            $table->text('remarks')->nullable();
            $table->enum('status', ['for_inspection','accepted','rejected','partial'])
                  ->default('for_inspection');
            $table->foreignId('inspected_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('inspected_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }
    // Reverses the migration.
    public function down(): void { Schema::dropIfExists('iars'); }
};