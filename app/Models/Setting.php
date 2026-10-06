<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

/**
 * System settings from Admin → Settings, stored as key/value rows.
 */
class Setting extends Model
{
    public const DEFAULTS = [
        'system_name'         => 'Supply Office',
        'institution'         => 'University of Antique – TLMC',
        'low_stock_threshold' => 10,
        'per_page'            => 15,
    ];

    protected $primaryKey = 'key';
    public $incrementing  = false;
    protected $keyType    = 'string';
    protected $fillable   = ['key', 'value'];

    /** Container key the values are cached under for the current request. */
    private const CACHE_KEY = 'settings.values';

    /** Every setting, with defaults for any not saved yet. Loaded once per request. */
    public static function values(): array
    {
        $app = app();

        if (!$app->bound(self::CACHE_KEY)) {
            try {
                $saved = Schema::hasTable('settings') ? static::pluck('value', 'key')->all() : [];
            } catch (\Throwable) {
                $saved = [];   // database unavailable (e.g. while showing an error page)
            }
            $values = array_merge(static::DEFAULTS, array_intersect_key($saved, static::DEFAULTS));
            $values['low_stock_threshold'] = (int) $values['low_stock_threshold'];
            $values['per_page']            = (int) $values['per_page'];
            $app->instance(self::CACHE_KEY, $values);
        }

        return $app->make(self::CACHE_KEY);
    }

    public static function get(string $key): mixed
    {
        return static::values()[$key] ?? null;
    }

    /** Rows per page for every paginated table. */
    public static function perPage(): int
    {
        return static::get('per_page');
    }

    public static function saveMany(array $values): void
    {
        foreach (array_intersect_key($values, static::DEFAULTS) as $key => $value) {
            static::updateOrCreate(['key' => $key], ['value' => $value]);
        }
        app()->forgetInstance(self::CACHE_KEY);
    }
}
