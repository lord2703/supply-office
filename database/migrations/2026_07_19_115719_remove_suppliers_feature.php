<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Save as: database/migrations/2026_07_20_000000_remove_suppliers_feature.php

return new class extends Migration
{
    public function up(): void
    {
        // Drop the foreign keys FIRST — MySQL won't let you drop
        // the suppliers table while these still reference it.
        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('supplier_id');
        });

        Schema::table('iars', function (Blueprint $table) {
            $table->dropConstrainedForeignId('supplier_id');
        });

        Schema::dropIfExists('suppliers');
    }

    public function down(): void
    {
        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('contact_person')->nullable();
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->string('address')->nullable();
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->timestamps();
        });

        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->foreignId('supplier_id')->nullable()->after('purchase_request_id')
                  ->constrained('suppliers')->nullOnDelete();
        });

        Schema::table('iars', function (Blueprint $table) {
            $table->foreignId('supplier_id')->nullable()->after('purchase_order_id')
                  ->constrained('suppliers')->nullOnDelete();
        });
    }
};