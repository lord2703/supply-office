<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Schema ->change() instead of raw ALTER ... MODIFY so this also runs on
// SQLite (the test database); on MySQL it produces the same statements.
return new class extends Migration
{
    private function senderRole(array $values): void
    {
        Schema::table('request_messages', fn (Blueprint $table) => $table->enum('sender_role', $values)->change());
    }

    public function up(): void
    {
        // Old 'ppmp' office messages become 'admin' (PPMP was merged into admin).
        $this->senderRole(['ccis', 'ppmp', 'admin']);
        DB::table('request_messages')->where('sender_role', 'ppmp')->update(['sender_role' => 'admin']);
        $this->senderRole(['ccis', 'admin']);
    }

    public function down(): void
    {
        $this->senderRole(['ccis', 'ppmp', 'admin']);
        DB::table('request_messages')->where('sender_role', 'admin')->update(['sender_role' => 'ppmp']);
        $this->senderRole(['ccis', 'ppmp']);
    }
};
