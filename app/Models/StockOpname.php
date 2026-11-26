<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockOpname extends Model
{
    protected $fillable = [
        'barang_id',
        'user_id',
        'system_stock',
        'physical_stock',
        'difference',
        'reason',
        'checked_at',
    ];

    protected function casts(): array
    {
        return [
            'checked_at' => 'date',
        ];
    }

    public function barang(): BelongsTo
    {
        return $this->belongsTo(Barang::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
