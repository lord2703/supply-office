<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Widen first, convert old rows, then narrow — safe on
        // both fresh databases and old ones that still have 'ppmp' rows.
        DB::statement("ALTER TABLE `users` MODIFY `role` ENUM('admin','ppmp','ccis') NOT NULL DEFAULT 'ccis'");
        DB::table('users')->where('role', 'ppmp')->update(['role' => 'ccis']);
        DB::statement("ALTER TABLE `users` MODIFY `role` ENUM('admin','ccis') NOT NULL DEFAULT 'ccis'");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE `users` MODIFY `role` ENUM('admin','ppmp','ccis') NOT NULL DEFAULT 'ppmp'");
        DB::table('users')->where('role', 'ccis')->update(['role' => 'ppmp']);
        DB::statement("ALTER TABLE `users` MODIFY `role` ENUM('admin','ppmp') NOT NULL DEFAULT 'ppmp'");
    }
};