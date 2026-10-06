<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Department.
class Department extends Model
{
    protected $fillable = ['name', 'description'];

    // Gets its transactions.
    public function transactions() {
        return $this->hasMany(Transaction::class);
    }

    // Gets the CCIS department ID, creating the department if missing.
    public static function ccisId(): int
    {
        return static::firstOrCreate(
            ['name' => 'CCIS'],
            ['description' => 'College of Computing and Information Sciences']
        )->id;
    }
}
