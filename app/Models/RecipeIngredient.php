<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RecipeIngredient extends Model
{
    protected $fillable = [
        'recipe_id',
        'barang_id',
        'quantity',
        'unit',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:3',
        ];
    }

    public function recipe(): BelongsTo
    {
        return $this->belongsTo(Recipe::class);
    }

    public function barang(): BelongsTo
    {
        return $this->belongsTo(Barang::class);
    }

    public function getUnitCostAttribute(): ?float
    {
        $barang = $this->barang;
        $hpp = $barang?->hpp;

        if ($barang === null || $hpp === null) {
            return null;
        }

        if (mb_strtolower(trim($this->unit)) === 'ml') {
            $size = $barang->getRawOriginal('ukuran_ml');
            if ($size === null && preg_match('/(\d+)\s*ml/i', $barang->nama_barang, $matches)) {
                $size = (int) $matches[1];
            }

            return $size !== null && $size > 0 ? (float) $hpp / $size : null;
        }

        return mb_strtolower(trim($this->unit)) === mb_strtolower(trim($barang->satuan))
            ? (float) $hpp
            : null;
    }

    public function getCostAttribute(): ?float
    {
        $unitCost = $this->unit_cost;

        return $unitCost === null ? null : $unitCost * (float) $this->quantity;
    }
}
