<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Creates the request_messages table.
return new class extends Migration {
    // Runs the migration.
    public function up(): void
    {
        Schema::create('request_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_request_id')->constrained('item_requests')->cascadeOnDelete();
            $table->foreignId('sender_id')->constrained('users')->cascadeOnDelete();
            $table->text('message');
            $table->enum('sender_role', ['ccis', 'ppmp']);
            $table->boolean('is_read')->default(false);
            $table->timestamps();
        });
    }

    // Reverses the migration.
    public function down(): void { Schema::dropIfExists('request_messages'); }
};
