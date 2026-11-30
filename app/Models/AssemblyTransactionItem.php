<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssemblyTransactionItem extends Model
{
    protected $fillable = [
        'assembly_transaction_id',
        'component_item_id',
        'sku_snapshot',
        'name_snapshot',
        'brand_snapshot',
        'quantity',
        'unit',
        'hpp_snapshot',
        'total_cost',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'hpp_snapshot' => 'decimal:2',
            'total_cost' => 'decimal:2',
        ];
    }

    public function component(): BelongsTo
    {
        return $this->belongsTo(
            InventoryItem::class,
            'component_item_id'
        )->withoutGlobalScopes();
    }
}