<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AssemblyTransaction extends Model
{
    protected $fillable = [
        'transaction_number',
        'product_item_id',
        'product_sku_snapshot',
        'product_name_snapshot',
        'product_brand_snapshot',
        'quantity',
        'unit',
        'total_component_cost',
        'status',
        'notes',
        'created_by',
        'posted_at',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'total_component_cost' => 'decimal:2',
            'posted_at' => 'datetime',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(
            InventoryItem::class,
            'product_item_id'
        )->withoutGlobalScopes();
    }

    public function items(): HasMany
    {
        return $this->hasMany(AssemblyTransactionItem::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}