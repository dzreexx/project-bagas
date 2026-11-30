<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Eloquent\Relations\HasMany;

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

    public function inboundOrders(): HasMany
{
    return $this->hasMany(InboundOrder::class, 'inventory_item_id');
}

public function outboundOrders(): HasMany
{
    return $this->hasMany(OutboundOrder::class, 'inventory_item_id');
}

    public function brandMaster()
    {
        return $this->belongsTo(Brand::class, 'brand', 'name');
    }

    public function assemblyComponents(): HasMany
{
    return $this->hasMany(InventoryAssembly::class, 'parent_item_id');
}

public function usedInAssemblies(): HasMany
{
    return $this->hasMany(InventoryAssembly::class, 'component_item_id');
}
public function stockMovements(): HasMany
{
    return $this->hasMany(StockMovement::class, 'inventory_item_id');
}

public function assemblyTransactions(): HasMany
{
    return $this->hasMany(AssemblyTransaction::class, 'product_item_id');
}

public function scrapTransactions(): HasMany
{
    return $this->hasMany(ScrapTransaction::class, 'inventory_item_id');
}

public function returnTransactions(): HasMany
{
    return $this->hasMany(ReturnTransaction::class, 'inventory_item_id');
}
}
