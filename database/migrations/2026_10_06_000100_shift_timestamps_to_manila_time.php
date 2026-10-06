<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// The app now runs on Asia/Manila time (config/app.php). Timestamps saved
// before that are in UTC, so they are moved forward 8 hours to match.
return new class extends Migration
{
    /** Framework tables that are left as they are. */
    private const SKIP = ['migrations', 'cache', 'cache_locks', 'sessions', 'jobs', 'job_batches',
                          'failed_jobs', 'password_reset_tokens'];

    public function up(): void
    {
        $this->shift(8);
    }

    public function down(): void
    {
        $this->shift(-8);
    }

    /** This database's own tables, each once (MySQL lists every database's tables). */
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

    private function shift(int $hours): void
    {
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
};
