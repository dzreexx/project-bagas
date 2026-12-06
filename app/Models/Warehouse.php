<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Warehouse extends Model
{
    protected $fillable = [
        'warehouse_code',
        'name',
        'type',
        'address',
        'city',
        'contact_person',
        'phone',
        'email',
        'capacity',
        'status',
        'description',
    ];

    public function inventoryItems(): HasMany
    {
        return $this->hasMany(InventoryItem::class);
    }

    public function shipments(): HasMany
    {
        return $this->hasMany(Shipment::class);
    }

    public function getTotalStockAttribute(): int
    {
        return (int) $this->inventoryItems()->sum('stock');
    }

    public function getTotalSkuAttribute(): int
    {
        return $this->inventoryItems()->count();
    }
    public function warehouseInventories(): HasMany
{
    return $this->hasMany(WarehouseInventory::class);
}
}
