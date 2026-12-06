<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InventoryCategory extends Model
{
    protected $fillable = [
        'code',
        'name',
        'sku_prefix',
        'status',
        'description',
    ];

    public function inventoryItems(): HasMany
    {
        return $this->hasMany(
            InventoryItem::class,
            'category',
            'code'
        );
    }
}
