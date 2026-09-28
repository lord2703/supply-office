<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Schema ->change() instead of raw ALTER ... MODIFY so this also runs on
// SQLite (the test database); on MySQL it produces the same statements.
return new class extends Migration
{
    private function role(array $values, string $default): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->enum('role', $values)->default($default)->change());
    }

    public function up(): void
    {
        // Widen first, convert old rows, then narrow — safe on
        // both fresh databases and old ones that still have 'ppmp' rows.
        $this->role(['admin', 'ppmp', 'ccis'], 'ccis');
        DB::table('users')->where('role', 'ppmp')->update(['role' => 'ccis']);
        $this->role(['admin', 'ccis'], 'ccis');
    }

    public function down(): void
    {
        $this->role(['admin', 'ppmp', 'ccis'], 'ppmp');
        DB::table('users')->where('role', 'ccis')->update(['role' => 'ppmp']);
        $this->role(['admin', 'ppmp'], 'ppmp');
    }
};
