<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Brings the Activity Design table in line with the University's PPMP
 * (Project Procurement Management Plan) Excel form. The Excel tracks, per
 * procurement package: Object of Expenditure, Recommended Mode of
 * Procurement, Pre-Procurement Conference, Start/End of Procurement
 * Activity, Expected Delivery/Implementation Period, Source of Funds, and
 * Budget Code — none of which previously existed on `activities`.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('activities', function (Blueprint $table) {
            $table->string('object_of_expenditure')->nullable()->after('description');
            $table->string('mode_of_procurement')->nullable()->after('object_of_expenditure');
            $table->string('pre_procurement_conference')->nullable()->after('mode_of_procurement');
            $table->date('procurement_start')->nullable()->after('pre_procurement_conference');
            $table->date('procurement_end')->nullable()->after('procurement_start');
            $table->date('expected_delivery')->nullable()->after('procurement_end');
            $table->string('source_of_funds')->nullable()->after('expected_delivery');
            $table->string('budget_code')->nullable()->after('source_of_funds');
        });
    }

    public function down(): void
    {
        Schema::table('activities', function (Blueprint $table) {
            $table->dropColumn([
                'object_of_expenditure',
                'mode_of_procurement',
                'pre_procurement_conference',
                'procurement_start',
                'procurement_end',
                'expected_delivery',
                'source_of_funds',
                'budget_code',
            ]);
        });
    }
};
