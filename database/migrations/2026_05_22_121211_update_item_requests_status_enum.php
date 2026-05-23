<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        DB::statement("
            ALTER TABLE item_requests
            MODIFY COLUMN status ENUM(
                'pending',
                'reviewing',
                'sent_to_admin',
                'admin_approved',
                'admin_partial',
                'admin_disapproved',
                'partial_offered',
                'partial_agreed',
                'approved',
                'disapproved',
                'cancelled'
            ) NOT NULL DEFAULT 'pending'
        ");

        Schema::table('item_requests', function (Blueprint $table) {
            if (!Schema::hasColumn('item_requests', 'admin_handled_by')) {
                $table->foreignId('admin_handled_by')
                      ->nullable()
                      ->constrained('users')
                      ->nullOnDelete()
                      ->after('handled_at');
            }
            if (!Schema::hasColumn('item_requests', 'admin_handled_at')) {
                $table->timestamp('admin_handled_at')
                      ->nullable()
                      ->after('admin_handled_by');
            }
        });
    }

    public function down(): void
    {
        DB::statement("
            ALTER TABLE item_requests
            MODIFY COLUMN status ENUM(
                'pending',
                'reviewing',
                'approved',
                'partial_offered',
                'partial_agreed',
                'disapproved',
                'cancelled'
            ) NOT NULL DEFAULT 'pending'
        ");

        Schema::table('item_requests', function (Blueprint $table) {
            $table->dropColumn(['admin_handled_by', 'admin_handled_at']);
        });
    }
};