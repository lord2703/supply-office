<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Adds the approval columns to activities.
return new class extends Migration
{
    // Runs the migration.
    public function up(): void
    {
        Schema::table('activities', function (Blueprint $table) {
            $table->enum('status', ['pending', 'approved', 'rejected'])
                  ->default('pending')->after('description');
            $table->text('review_remarks')->nullable()->after('status');
            $table->foreignId('reviewed_by')->nullable()->after('review_remarks')
                  ->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable()->after('reviewed_by');
        });

        \Illuminate\Support\Facades\DB::table('activities')->update(['status' => 'approved']);
    }

    // Reverses the migration.
    public function down(): void
    {
        Schema::table('activities', function (Blueprint $table) {
            $table->dropConstrainedForeignId('reviewed_by');
            $table->dropColumn(['status', 'review_remarks', 'reviewed_at']);
        });
    }
};