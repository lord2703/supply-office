<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Audit trail: one row per action (approve, issue, delete, sign in, ...).
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('user_name')->nullable();      // kept if the user is later deleted
            $table->string('role', 20)->nullable();
            $table->string('action', 120);                // route name, e.g. admin.po.approve
            $table->string('status', 20)->default('success'); // success | refused
            $table->string('subject')->nullable();         // e.g. PO-0020
            $table->text('description')->nullable();       // the message shown to the user
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->timestamp('created_at')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
    }
};
