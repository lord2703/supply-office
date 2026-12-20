<?php

use App\Support\EnumColumn;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Adds the processing status to purchase_orders.
return new class extends Migration
{
    // Runs the migration.
    public function up(): void
    {
        EnumColumn::change('purchase_orders', 'status',
            ['pending', 'approved', 'processing', 'delivered', 'cancelled'], 'pending');
    }

    // Reverses the migration.
    public function down(): void
    {
        EnumColumn::change('purchase_orders', 'status',
            ['pending', 'approved', 'delivered', 'cancelled'], 'pending');
    }
};
