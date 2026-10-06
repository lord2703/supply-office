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
     * Id of the CCIS department (created if missing). All CCIS records use it.
     */
    public static function ccisId(): int
    {
        return static::firstOrCreate(
            ['name' => 'CCIS'],
            ['description' => 'College of Computing and Information Sciences']
        )->id;
    }
}
