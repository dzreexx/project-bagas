<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class InventoryItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'sku_code',
        'name',
        'brand',
        'category',
        'rack_location',
        'batch_or_note',
        'stock',
        'min_stock',
        'unit',
        'hpp',
        'selling_price',
    ];

    protected static function booted(): void
    {
        static::addGlobalScope('active_brand', function (Builder $builder) {
            if (app()->runningInConsole()) {
                return;
            }

            $activeBrand = session('active_brand');

            // Filter otomatis hanya SKU yang sesuai dengan Brand yang dipilih di Sidebar
            if ($activeBrand && $activeBrand !== 'ALL' && Schema::hasColumn('inventory_items', 'brand')) {
                $builder->where('inventory_items.brand', $activeBrand);
            }
        });
    }

    public function brandMaster()
    {
        return $this->belongsTo(Brand::class, 'brand', 'name');
    }
}
