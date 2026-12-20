<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Keeps the name of the person who asked for the items, typed by CCIS on each request.
return new class extends Migration
{
    private const TABLES = ['item_requests', 'ris'];

    // Runs the migration.
    public function up(): void
    {
        foreach (self::TABLES as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->string('requester_name', 100)->nullable();
                $table->string('requester_title', 100)->nullable();
            });
        }
    }

    // Reverses the migration.
    public function down(): void
    {
        foreach (self::TABLES as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->dropColumn(['requester_name', 'requester_title']);
            });
        }
    }
};
