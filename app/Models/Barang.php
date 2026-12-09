<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Barang extends Model
{
    use SoftDeletes;

    public const CRITICAL_STOCK_THRESHOLD = 2;

    protected $fillable = [
        'kode_barang',
        'nama_barang',
        'kategori',
        'satuan',
        'stok',
        'stok_minimum',
        'lokasi',
        'keterangan',
        'ukuran_ml',
        'stok_fisik',
        'stok_fisik_at',
    ];

    protected function casts(): array
    {
        return [
            'ukuran_ml' => 'integer',
            'stok_fisik' => 'integer',
            'stok_fisik_at' => 'datetime',
        ];
    }

    public function transaksiStoks(): HasMany
    {
        return $this->hasMany(TransaksiStok::class);
    }

    /**
     * Ukuran botol dalam ml (dari kolom, nama barang, atau default 700ml).
     */
    public function getUkuranMlAttribute(): int
    {
        if (isset($this->attributes['ukuran_ml'])) {
            return (int) $this->attributes['ukuran_ml'];
        }

        if (preg_match('/(\d+)\s*ml/i', $this->nama_barang, $matches)) {
            return (int) $matches[1];
        }

        return 700;
    }

    public function getVolumeMlAttribute(): int
    {
        return ($this->stok ?? 0) * $this->ukuran_ml;
    }

    public function getIsCriticalAttribute(): bool
    {
        return $this->stok <= self::CRITICAL_STOCK_THRESHOLD;
    }

    public function getStatusLabelAttribute(): string
    {
        $stok = $this->stok ?? 0;
        $min = $this->stok_minimum ?? 3;

        if ($this->is_critical) {
            return 'Kritis';
        }

        if ($stok <= $min) {
            return 'Hampir Habis';
        }

        return 'Aman';
    }

    public function getBrandAttribute(): string
    {
        if (empty($this->keterangan)) {
            return '';
        }

        $description = trim($this->keterangan);

        if (str_starts_with($description, 'Brand:')) {
            return trim(substr($description, strlen('Brand:')));
        }

        return $description;
    }
}
