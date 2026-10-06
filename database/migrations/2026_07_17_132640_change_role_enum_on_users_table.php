<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Limits the user roles to admin and ccis.
return new class extends Migration
{
    // Sets the allowed roles and the default role.
    private function role(array $values, string $default): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->enum('role', $values)->default($default)->change());
    }

    // Runs the migration.
    public function up(): void
    {
        $this->role(['admin', 'ppmp', 'ccis'], 'ccis');
        DB::table('users')->where('role', 'ppmp')->update(['role' => 'ccis']);
        $this->role(['admin', 'ccis'], 'ccis');
    }

    // Reverses the migration.
    public function down(): void
    {
        $this->role(['admin', 'ppmp', 'ccis'], 'ppmp');
        DB::table('users')->where('role', 'ccis')->update(['role' => 'ppmp']);
        $this->role(['admin', 'ppmp'], 'ppmp');
    }
};
