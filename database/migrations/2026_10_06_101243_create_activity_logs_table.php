<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

// Creates the activity_logs table.
return new class extends Migration
{
    // Runs the migration.
    public function up(): void
    {
        if ($this->ranUnderOldName()) {
            return;
        }

        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('user_name')->nullable();
            $table->string('role', 20)->nullable();
            $table->string('action', 120);
            $table->string('status', 20)->default('success');
            $table->string('subject')->nullable();
            $table->text('description')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->timestamp('created_at')->nullable()->index();
        });
    }

    // Reverses the migration.
    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
    }

    // Removes the record of this migration under its old file name, and returns true if it was there.
    private function ranUnderOldName(): bool
    {
        return DB::table(config('database.migrations.table', 'migrations'))->where('migration', '2026_10_06_000200_create_activity_logs_table')->delete() > 0;
    }
};
