<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryIdempotencyKey extends Model
{
    protected $fillable = [
        'user_id',
        'transaksi_stok_id',
        'key',
        'request_hash',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function transaksiStok(): BelongsTo
    {
        return $this->belongsTo(TransaksiStok::class);
    }
}
