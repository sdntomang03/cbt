<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Barang extends Model
{
    protected $fillable = [
        'year',
        'arkas_id',
        'name',
    ];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
        ];
    }
}
