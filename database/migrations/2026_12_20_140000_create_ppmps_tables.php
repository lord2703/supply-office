<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Creates the Project Procurement Management Plans (PPMP) and their items.
return new class extends Migration
{
    // Runs the migration.
    public function up(): void
    {
        Schema::create('ppmps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('department_id')->constrained('departments');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedSmallInteger('fiscal_year');
            $table->string('end_user', 150);
            $table->unsignedSmallInteger('number');
            $table->string('type', 20)->default('indicative');
            $table->string('unit_head', 100)->nullable();
            $table->string('unit_head_title', 100)->nullable();
            $table->string('status', 20)->default('draft');
            $table->text('review_remarks')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->unique(['department_id', 'fiscal_year', 'end_user', 'number']);
        });

        Schema::create('ppmp_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ppmp_id')->constrained('ppmps')->cascadeOnDelete();
            $table->foreignId('inventory_item_id')->nullable()->constrained('inventory_items')->nullOnDelete();
            $table->text('description');
            $table->string('object_of_expenditure', 150);
            $table->string('project_type', 50);
            $table->string('item_name');
            $table->unsignedInteger('quantity');
            $table->string('unit', 50);
            $table->decimal('unit_cost', 12, 2);
            $table->string('mode_of_procurement', 100);
            $table->string('pre_procurement_conference', 7)->nullable();
            $table->string('procurement_start', 7);
            $table->string('procurement_end', 7);
            $table->string('expected_delivery', 20);
            $table->string('source_of_funds', 150);
            $table->string('fund_code', 50)->nullable();
            $table->string('supporting_documents', 500)->nullable();
            $table->string('remarks', 500)->nullable();
            $table->timestamps();
        });
    }

    // Reverses the migration.
    public function down(): void
    {
        Schema::dropIfExists('ppmp_items');
        Schema::dropIfExists('ppmps');
    }
};
