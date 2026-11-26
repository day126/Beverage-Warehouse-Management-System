<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class WarehouseSetting extends Model
{
    protected $fillable = [
        'scope',
        'warehouse_name',
        'address',
        'phone',
        'email',
        'default_stock_minimum',
        'critical_stock_threshold',
        'milliliters_per_point',
        'locations',
    ];

    protected function casts(): array
    {
        return [
            'default_stock_minimum' => 'integer',
            'critical_stock_threshold' => 'integer',
            'milliliters_per_point' => 'integer',
            'locations' => 'array',
        ];
    }

    public static function current(): self
    {
        $attributes = Cache::remember('warehouse-settings.current', 300, function (): array {
            if (! Schema::hasTable('warehouse_settings')) {
                return self::defaults();
            }

            return self::query()
                ->where('scope', 'warehouse')
                ->first()
                ?->attributesToArray() ?? self::defaults();
        });

        return new self($attributes);
    }

    public static function defaults(): array
    {
        return [
            'scope' => 'warehouse',
            'warehouse_name' => 'Gudang F&B',
            'address' => null,
            'phone' => null,
            'email' => null,
            'default_stock_minimum' => 3,
            'critical_stock_threshold' => 2,
            'milliliters_per_point' => 70,
            'locations' => ['Gudang Utama', 'Bar Speed Rail', 'Back Bar Display'],
        ];
    }

    public static function clearCache(): void
    {
        Cache::forget('warehouse-settings.current');
    }
}
