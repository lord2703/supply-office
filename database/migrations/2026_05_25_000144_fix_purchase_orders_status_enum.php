<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
{
    DB::statement("ALTER TABLE purchase_orders MODIFY COLUMN status ENUM('pending','approved','processing','delivered','cancelled') NOT NULL DEFAULT 'pending'");
}

public function down(): void
{
    DB::statement("ALTER TABLE purchase_orders MODIFY COLUMN status ENUM('pending','approved','delivered','cancelled') NOT NULL DEFAULT 'pending'");
}
};
