<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Moves the old UTC timestamps to Manila time.
return new class extends Migration
{
    private const SKIP = ['migrations', 'cache', 'cache_locks', 'sessions', 'jobs', 'job_batches',
                          'failed_jobs', 'password_reset_tokens'];

    // Moves the timestamps forward 8 hours.
    public function up(): void
    {
        if ($this->ranUnderOldName()) {
            return;
        }

        $this->shift(8);
    }

    // Moves the timestamps back 8 hours.
    public function down(): void
    {
        $this->shift(-8);
    }

    // Gets this database's own tables.
    public static function tables(): array
    {
        $schema = DB::getDriverName() === 'sqlite' ? 'main' : DB::connection()->getDatabaseName();

        $names = collect(Schema::getTables())
            ->filter(fn ($t) => ($t['schema'] ?? $schema) === $schema)
            ->pluck('name')
            ->unique()
            ->reject(fn ($name) => in_array($name, self::SKIP, true));

        return $names->values()->all();
    }

    // Moves every timestamp by the given hours.
    private function shift(int $hours): void
    {
        // PostgreSQL databases were never used before this change, so they have no UTC timestamps.
        if (DB::getDriverName() === 'pgsql') {
            return;
        }

        $sqlite = DB::getDriverName() === 'sqlite';

        foreach (self::tables() as $table) {

            foreach (Schema::getColumns($table) as $column) {
                if (!in_array(strtolower($column['type_name']), ['timestamp', 'datetime'], true)) {
                    continue;
                }

                $name = $column['name'];
                $expr = $sqlite
                    ? DB::raw("datetime(\"$name\", '" . sprintf('%+d', $hours) . " hours')")
                    : DB::raw("DATE_ADD(`$name`, INTERVAL $hours HOUR)");

                DB::table($table)->whereNotNull($name)->update([$name => $expr]);
            }
        }
    }

    // Removes the record of this migration under its old file name, and returns true if it was there.
    private function ranUnderOldName(): bool
    {
        return DB::table(config('database.migrations.table', 'migrations'))->where('migration', '2026_10_06_000100_shift_timestamps_to_manila_time')->delete() > 0;
    }
};
