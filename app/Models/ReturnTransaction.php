<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReturnTransaction extends Model
{
    protected $fillable = [
        'transaction_number',
        'return_type',
        'inventory_item_id',
        'sku_snapshot',
        'name_snapshot',
        'brand_snapshot',
        'quantity',
        'unit',
        'partner_name',
        'reason',
        'condition_status',
        'description',
        'status',
        'created_by',
        'reviewed_by',
        'reviewed_at',
        'review_notes',
        'posted_at',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'reviewed_at' => 'datetime',
            'posted_at' => 'datetime',
        ];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(
            InventoryItem::class,
            'inventory_item_id'
        )->withoutGlobalScopes();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}