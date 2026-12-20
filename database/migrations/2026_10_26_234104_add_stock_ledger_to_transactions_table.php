<?php

use App\Support\EnumColumn;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Turns transactions into a stock ledger: stock-ins, where each movement came from, and its reference.
return new class extends Migration
{
    // Runs the migration.
    public function up(): void
    {
        EnumColumn::change('transactions', 'type', ['stock_in', 'stock_out'], 'stock_out');

        Schema::table('transactions', function (Blueprint $table) {
            $table->string('source', 20)->default('manual')->after('type');
            $table->string('reference', 40)->nullable()->after('source');
            $table->string('recipient')->nullable()->change();
            $table->unsignedBigInteger('department_id')->nullable()->change();
        });

        foreach (DB::table('transactions')->get(['id', 'remarks']) as $row) {
            $remarks = (string) $row->remarks;
            if (preg_match('/^(RIS-\d+) issued/', $remarks, $m)) {
                DB::table('transactions')->where('id', $row->id)->update(['source' => 'ris', 'reference' => $m[1]]);
            } elseif (str_starts_with($remarks, 'Partial request delivered:')) {
                DB::table('transactions')->where('id', $row->id)->update(['source' => 'legacy']);
            }
        }
    }

    // Reverses the migration.
    public function down(): void
    {
        DB::table('transactions')->where('type', 'stock_in')->delete();
        DB::table('transactions')->whereNull('recipient')->update(['recipient' => '']);
        $ccis = DB::table('departments')->where('name', 'CCIS')->value('id');
        if ($ccis) {
            DB::table('transactions')->whereNull('department_id')->update(['department_id' => $ccis]);
        }

        Schema::table('transactions', function (Blueprint $table) {
            $table->dropColumn(['source', 'reference']);
        });
        EnumColumn::change('transactions', 'type', ['stock_out'], 'stock_out');

        Schema::table('transactions', function (Blueprint $table) {
            $table->string('recipient')->nullable(false)->change();
        });
    }
};
