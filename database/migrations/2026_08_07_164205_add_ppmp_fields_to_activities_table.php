<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Adds the PPMP (Project Procurement Management Plan) form fields to
 * activities: object of expenditure, mode of procurement, pre-procurement
 * conference, procurement start/end, expected delivery, source of funds
 * and budget code.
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
