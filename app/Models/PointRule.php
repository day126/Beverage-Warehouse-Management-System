<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PointRule extends Model
{
    protected $fillable = [
        'volume_ml',
        'points',
    ];

    protected function casts(): array
    {
        return [
            'volume_ml' => 'integer',
            'points' => 'decimal:2',
        ];
    }
}
