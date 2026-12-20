<?php

namespace App\Support;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Changes the allowed values of an enum column in a migration.
class EnumColumn
{
    // Sets the allowed values and the default. PostgreSQL keeps the values in a check constraint,
    // which Laravel's change() can't replace.
    public static function change(string $table, string $column, array $values, ?string $default = null): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            Schema::table($table, function (Blueprint $blueprint) use ($column, $values, $default) {
                $definition = $blueprint->enum($column, $values);
                if ($default !== null) {
                    $definition->default($default);
                }
                $definition->change();
            });
            return;
        }

        $quote      = fn (string $value) => "'" . str_replace("'", "''", $value) . "'";
        $constraint = "{$table}_{$column}_check";
        $allowed    = implode(', ', array_map($quote, $values));

        DB::statement("alter table \"$table\" drop constraint if exists \"$constraint\"");
        DB::statement("alter table \"$table\" add constraint \"$constraint\" check (\"$column\" in ($allowed))");
        if ($default !== null) {
            DB::statement("alter table \"$table\" alter column \"$column\" set default " . $quote($default));
        }
    }
}
