<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
// ── FILE 3: 2026_05_16_000003_add_ccis_role_to_users.php ──

return new class extends Migration {
    public function up(): void
    {
        \Illuminate\Support\Facades\DB::statement(
            "ALTER TABLE users MODIFY COLUMN role ENUM('admin','ppmp','ccis') NOT NULL DEFAULT 'ccis'"
        );
    }

    public function down(): void
    {
        \Illuminate\Support\Facades\DB::statement(
            "ALTER TABLE users MODIFY COLUMN role ENUM('admin','ppmp') NOT NULL DEFAULT 'ppmp'"
        );
    }
};