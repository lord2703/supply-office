<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->string('delivery_terms')->nullable()->after('remarks');
            $table->timestamp('processing_at')->nullable()->after('remarks');
            $table->timestamp('delivered_at')->nullable()->after('processing_at');
            $table->string('signatory')->nullable()->after('delivered_at');
            $table->unsignedBigInteger('approved_by')->nullable()->after('signatory');
            $table->timestamp('approved_at')->nullable()->after('approved_by');
        });
    }

    public function down(): void
    {
        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->dropColumn(['delivery_terms','processing_at','delivered_at','signatory','approved_by','approved_at']);
        });
    }
};