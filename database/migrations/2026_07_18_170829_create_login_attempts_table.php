<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Creates the login_attempts table.
return new class extends Migration {
    // Runs the migration.
    public function up(): void
    {
        Schema::create('login_attempts', function (Blueprint $table) {
            $table->id();
            $table->string('username');
            $table->foreignId('user_id')->nullable()
                  ->constrained()->nullOnDelete();
            $table->string('ip_address', 45);
            $table->string('user_agent', 500)->nullable();
            $table->boolean('successful')->default(false);
            $table->boolean('locked_out')->default(false);
            $table->timestamps();

            $table->index(['username', 'created_at']);
            $table->index(['ip_address', 'created_at']);
        });
    }

    // Reverses the migration.
    public function down(): void
    {
        Schema::dropIfExists('login_attempts');
    }
};