<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Creates the table for PDFs kept in the database (ATTACHMENT_STORE=database).
return new class extends Migration
{
    // Runs the migration.
    public function up(): void
    {
        Schema::create('stored_attachments', function (Blueprint $table) {
            $table->id();
            $table->string('path')->unique();
            $table->longText('content');
            $table->timestamp('created_at')->nullable();
        });
    }

    // Reverses the migration.
    public function down(): void
    {
        Schema::dropIfExists('stored_attachments');
    }
};
