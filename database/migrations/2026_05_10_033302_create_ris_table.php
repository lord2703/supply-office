<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Creates the ris table.
return new class extends Migration {
    // Runs the migration.
    public function up(): void {
        Schema::create('ris', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inventory_item_id')->constrained('inventory_items')->cascadeOnDelete();
            $table->foreignId('department_id')->constrained('departments')->cascadeOnDelete();
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->integer('quantity_requested');
            $table->integer('quantity_issued')->nullable();
            $table->string('purpose');
            $table->text('remarks')->nullable();
            $table->enum('status', ['pending','approved','issued','denied'])->default('pending');
            $table->timestamp('issued_at')->nullable();
            $table->timestamps();
        });
    }
    // Reverses the migration.
    public function down(): void { Schema::dropIfExists('ris'); }
};