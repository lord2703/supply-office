<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Limits the chat sender roles to admin and ccis.
return new class extends Migration
{
    // Sets the allowed sender roles and the default.
    private function senderRole(array $values): void
    {
        Schema::table('request_messages', fn (Blueprint $table) => $table->enum('sender_role', $values)->change());
    }

    // Runs the migration.
    public function up(): void
    {
        $this->senderRole(['ccis', 'ppmp', 'admin']);
        DB::table('request_messages')->where('sender_role', 'ppmp')->update(['sender_role' => 'admin']);
        $this->senderRole(['ccis', 'admin']);
    }

    // Reverses the migration.
    public function down(): void
    {
        $this->senderRole(['ccis', 'ppmp', 'admin']);
        DB::table('request_messages')->where('sender_role', 'admin')->update(['sender_role' => 'ppmp']);
        $this->senderRole(['ccis', 'ppmp']);
    }
};
