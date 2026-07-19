<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Old 'ppmp' office messages become 'admin' (PPMP was merged into admin).
        DB::statement("ALTER TABLE `request_messages` MODIFY `sender_role` ENUM('ccis','ppmp','admin') NOT NULL");
        DB::table('request_messages')->where('sender_role', 'ppmp')->update(['sender_role' => 'admin']);
        DB::statement("ALTER TABLE `request_messages` MODIFY `sender_role` ENUM('ccis','admin') NOT NULL");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE `request_messages` MODIFY `sender_role` ENUM('ccis','ppmp','admin') NOT NULL");
        DB::table('request_messages')->where('sender_role', 'admin')->update(['sender_role' => 'ppmp']);
        DB::statement("ALTER TABLE `request_messages` MODIFY `sender_role` ENUM('ccis','ppmp') NOT NULL");
    }
};