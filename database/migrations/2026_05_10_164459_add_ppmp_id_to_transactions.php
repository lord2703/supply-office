<?php
// database/migrations/2026_05_10_100000_add_ppmp_id_to_transactions_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('transactions', function (Blueprint $table) {
            $table->foreignId('ppmp_id')
                  ->nullable()
                  ->after('department_id')
                  ->constrained('ppmps')
                  ->nullOnDelete();
        });
    }

    public function down(): void {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropForeign(['ppmp_id']);
            $table->dropColumn('ppmp_id');
        });
    }
};