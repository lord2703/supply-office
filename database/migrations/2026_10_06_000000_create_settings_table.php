<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// System settings used to live only in the cache ('system_settings'),
// where clearing the cache wiped them. Keep them in a table instead and
// carry over whatever was saved.
return new class extends Migration
{
    public function up(): void
    {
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

    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};
