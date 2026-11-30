<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryAssembly extends Model
{
    protected $fillable = [
        'parent_item_id',
        'component_item_id',
        'quantity_required',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'quantity_required' => 'integer',
        ];
    }

    public function parentItem(): BelongsTo
{
    return $this->belongsTo(
        InventoryItem::class,
        'parent_item_id'
    )->withoutGlobalScopes();
}

public function componentItem(): BelongsTo
{
    return $this->belongsTo(
        InventoryItem::class,
        'component_item_id'
    )->withoutGlobalScopes();
}
}