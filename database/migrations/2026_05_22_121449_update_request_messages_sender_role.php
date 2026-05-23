<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        DB::statement("
            ALTER TABLE request_messages
            MODIFY COLUMN sender_role ENUM('ccis', 'ppmp', 'admin') NOT NULL
        ");
    }

    public function down(): void
    {
        DB::statement("
            ALTER TABLE request_messages
            MODIFY COLUMN sender_role ENUM('ccis', 'ppmp') NOT NULL
        ");
    }
};