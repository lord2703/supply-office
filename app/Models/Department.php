<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Department extends Model
{
    protected $fillable = ['name', 'description'];

    public function transactions() {
        return $this->hasMany(Transaction::class);
    }

    /**
     * The system serves the CCIS department only and users have no
     * department column, so every CCIS action is filed under this one row.
     */
    public static function ccisId(): int
    {
        return static::firstOrCreate(
            ['name' => 'CCIS'],
            ['description' => 'College of Computing and Information Sciences']
        )->id;
    }
}
