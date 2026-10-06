<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Makes no changes; kept so the migration history stays the same.
return new class extends Migration
{
    // Runs the migration.
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
        });
    }

    // Reverses the migration.
    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
        });
    }
};
