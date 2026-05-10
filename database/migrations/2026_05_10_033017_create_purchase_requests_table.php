<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('purchase_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ppmp_id')->nullable()->constrained('ppmps')->nullOnDelete();
            $table->string('item_description');
            $table->string('category');
            $table->string('unit');
            $table->integer('quantity');
            $table->decimal('estimated_cost', 12, 2)->default(0);
            $table->enum('quarter', ['Q1','Q2','Q3','Q4']);
            $table->year('fiscal_year');
            $table->text('remarks')->nullable();
            $table->enum('status', ['pending','approved','rejected','processing','completed'])
                  ->default('pending');
            $table->boolean('po_generated')->default(false);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('purchase_requests'); }
};