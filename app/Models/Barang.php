<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Barang extends Model
{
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
        'hpp',
        'supplier',
        'supplier_id',
    ];

    protected function casts(): array
    {
        return [
            'ukuran_ml' => 'integer',
            'hpp' => 'decimal:2',
        ];
    }

    public function transaksiStoks(): HasMany
    {
        return $this->hasMany(TransaksiStok::class);
    }

    public function purchaseOrders(): HasMany
    {
        return $this->hasMany(PurchaseOrder::class);
    }

    public function supplierRelation(): BelongsTo
    {
        return $this->belongsTo(Supplier::class, 'supplier_id');
    }

    public function stockOpnames(): HasMany
    {
        return $this->hasMany(StockOpname::class);
    }

    public function recipeIngredients(): HasMany
    {
        return $this->hasMany(RecipeIngredient::class);
    }

    /**
     * Get bottle size in ml (extracted from name or default 700ml).
     */
    public function getUkuranMlAttribute()
    {
        if (isset($this->attributes['ukuran_ml'])) {
            return (int) $this->attributes['ukuran_ml'];
        }

        if (preg_match('/(\d+)\s*ml/i', $this->nama_barang, $matches)) {
            return (int) $matches[1];
        }

        return 700;
    }

    /**
     * Total liquid volume in ml.
     */
    public function getVolumeMlAttribute()
    {
        return ($this->stok ?? 0) * $this->ukuran_ml;
    }

    /**
     * Poin untuk satu botol.
     */
    public function getPoinAttribute(): float
    {
        $pointRule = PointRule::query()
            ->where('volume_ml', $this->ukuran_ml)
            ->value('points');

        if ($pointRule !== null) {
            return (float) $pointRule;
        }

        $mlPerPoint = (int) (WarehouseSetting::current()->milliliters_per_point ?? 70);
        $mlPerPoint = $mlPerPoint > 0 ? $mlPerPoint : 70;

        return $this->ukuran_ml > 0
            ? round($this->ukuran_ml / $mlPerPoint, 1)
            : 0.0;
    }

    public function getIsCriticalAttribute(): bool
    {
        $threshold = (int) (WarehouseSetting::current()->critical_stock_threshold ?? 2);
        $threshold = $threshold >= 0 ? $threshold : 2;

        return $this->stok <= $threshold;
    }

    /**
     * Saldo poin konversi (70ml = 1.0 poin).
     */
    public function getSaldoPoinAttribute(): float
    {
        $pointRule = PointRule::query()
            ->where('volume_ml', $this->ukuran_ml)
            ->value('points');

        if ($pointRule !== null) {
            return round((float) $pointRule * ($this->stok ?? 0), 2);
        }

        $mlPerPoint = (int) (WarehouseSetting::current()->milliliters_per_point ?? 70);
        $mlPerPoint = $mlPerPoint > 0 ? $mlPerPoint : 70;

        return $this->volume_ml > 0
            ? round($this->volume_ml / $mlPerPoint, 1)
            : 0.0;
    }

    /**
     * HPP / harga per botol.
     */
    public function getHppAttribute(): ?string
    {
        if (isset($this->attributes['hpp'])) {
            return $this->attributes['hpp'];
        }

        return null;
    }

    /**
     * Biaya per ml.
     */
    public function getBiayaPerMlAttribute()
    {
        return $this->ukuran_ml > 0 ? round($this->hpp / $this->ukuran_ml, 1) : 0;
    }

    /**
     * Status stok badge label.
     */
    public function getStatusLabelAttribute()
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

    /**
     * Producer / Brand.
     */
    public function getBrandAttribute()
    {
        if (! empty($this->keterangan)) {
            $description = trim($this->keterangan);

            if (str_starts_with($description, 'Brand:')) {
                return trim(substr($description, strlen('Brand:')));
            }

            return $description;
        }

        $brands = [
            'Absolut' => 'Pernod Ricard',
            'Bombay' => 'Bacardi Ltd',
            'Bacardi' => 'Bacardi Ltd',
            'Cuervo' => 'Becle S.A.',
            'Johnnie' => 'Diageo',
            'Cointreau' => 'Rémy Cointreau',
            'Bols' => 'Lucas Bols',
            'Disaronno' => 'Illva Saronno',
            'Hendrick' => 'William Grant & Sons',
        ];

        foreach ($brands as $key => $brand) {
            if (stripos($this->nama_barang, $key) !== false) {
                return $brand;
            }
        }

        return '';
    }
}
