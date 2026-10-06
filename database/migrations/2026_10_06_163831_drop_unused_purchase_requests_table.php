<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Removes the old purchase_requests table, which was replaced by item_requests.
return new class extends Migration
{
    // Runs the migration.
    public function up(): void
    {
        if (Schema::hasColumn('purchase_orders', 'purchase_request_id')) {
            Schema::table('purchase_orders', function (Blueprint $table) {
                $table->dropForeign(['purchase_request_id']);
                $table->dropColumn('purchase_request_id');
            });
        }

        Schema::dropIfExists('purchase_requests');
    }

    // Reverses the migration.
    public function down(): void
    {
        Schema::create('purchase_requests', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('ppmp_id')->nullable();
            $table->string('item_description');
            $table->string('category');
            $table->string('classification')->nullable();
            $table->string('unit');
            $table->integer('quantity');
            $table->decimal('estimated_cost', 12, 2)->default(0);
            $table->enum('quarter', ['Q1', 'Q2', 'Q3', 'Q4']);
            $table->year('fiscal_year');
            $table->text('remarks')->nullable();
            $table->text('review_remarks')->nullable();
            $table->enum('status', ['pending', 'approved', 'rejected', 'processing', 'completed'])->default('pending');
            $table->boolean('po_generated')->default(false);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
        });

        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->foreignId('purchase_request_id')->nullable()->after('id')->constrained('purchase_requests')->nullOnDelete();
        });
    }
};
