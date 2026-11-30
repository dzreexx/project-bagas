<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Brand extends Model
{
    use HasFactory;

    protected $fillable = [
        'brand_code',
        'name',
        'company_name',
        'pic_name',
        'pic_Contact',
        'email',
        'origin_country',
        'status',
        'description',
    ];

    /**
     * Relasi ke item inventaris berdasarkan nama brand (tanpa terpengaruh filter active_brand di sidebar)
     */
    public function inventoryItems()
    {
        return $this->hasMany(InventoryItem::class, 'brand', 'name')
            ->withoutGlobalScope('active_brand');
    }
}
