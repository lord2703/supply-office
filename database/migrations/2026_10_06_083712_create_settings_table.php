<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Creates the settings table.
return new class extends Migration
{
    // Runs the migration.
    public function up(): void
    {
        if ($this->ranUnderOldName()) {
            return;
        }

        Schema::create('settings', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        $saved = Cache::get('system_settings');
        if (is_array($saved)) {
            foreach (['system_name', 'institution', 'low_stock_threshold', 'per_page'] as $key) {
                if (array_key_exists($key, $saved)) {
                    DB::table('settings')->insert([
                        'key' => $key, 'value' => $saved[$key], 'created_at' => now(), 'updated_at' => now(),
                    ]);
                }
            }
        }
    }

    // Reverses the migration.
    public function down(): void
    {
        Schema::dropIfExists('settings');
    }

    // Removes the record of this migration under its old file name, and returns true if it was there.
    private function ranUnderOldName(): bool
    {
        return DB::table(config('database.migrations.table', 'migrations'))->where('migration', '2026_10_06_000000_create_settings_table')->delete() > 0;
    }
};
