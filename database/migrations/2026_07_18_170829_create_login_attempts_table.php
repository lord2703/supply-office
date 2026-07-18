<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Save as: database/migrations/2026_07_19_000001_create_login_attempts_table.php
// Then run: php artisan migrate

return new class extends Migration {
    public function up(): void
    {
        Schema::create('login_attempts', function (Blueprint $table) {
            $table->id();
            $table->string('username');                 // what was typed (may not be a real user)
            $table->foreignId('user_id')->nullable()    // matched user, if the username exists
                  ->constrained()->nullOnDelete();
            $table->string('ip_address', 45);           // 45 chars fits IPv6
            $table->string('user_agent', 500)->nullable();
            $table->boolean('successful')->default(false);
            $table->boolean('locked_out')->default(false); // this attempt triggered a lockout
            $table->timestamps();

            $table->index(['username', 'created_at']);
            $table->index(['ip_address', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('login_attempts');
    }
};