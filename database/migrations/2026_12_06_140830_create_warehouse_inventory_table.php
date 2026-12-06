
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('warehouse_inventory', function (Blueprint $table) {
            $table->id();

            $table->foreignId('inventory_item_id')
                ->constrained('inventory_items')
                ->cascadeOnDelete();

            $table->foreignId('warehouse_id')
                ->constrained('warehouses')
                ->restrictOnDelete();

            $table->unsignedInteger('stock')->default(0);
            $table->unsignedInteger('min_stock')->default(10);

            $table->string('rack_location', 120)->nullable();

            $table->timestamps();

            $table->unique(
                ['inventory_item_id', 'warehouse_id'],
                'warehouse_inventory_item_warehouse_unique'
            );

            $table->index(['warehouse_id', 'stock']);
        });

        // Pindahkan saldo SKU lama ke warehouse yang sudah ditentukan.
        DB::table('inventory_items')
            ->whereNotNull('warehouse_id')
            ->orderBy('id')
            ->chunkById(500, function ($items) {
                $now = now();

                $rows = $items->map(function ($item) use ($now) {
                    return [
                        'inventory_item_id' => $item->id,
                        'warehouse_id' => $item->warehouse_id,
                        'stock' => $item->stock,
                        'min_stock' => $item->min_stock,
                        'rack_location' => $item->rack_location,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                })->all();

                DB::table('warehouse_inventory')->insertOrIgnore($rows);
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('warehouse_inventory');
    }
};
