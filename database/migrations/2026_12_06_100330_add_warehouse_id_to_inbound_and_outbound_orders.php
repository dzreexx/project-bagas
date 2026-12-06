
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Tambahkan warehouse_id ke inbound_orders
        Schema::table('inbound_orders', function (Blueprint $table) {
            $table->unsignedBigInteger('warehouse_id')
                ->nullable()
                ->after('inventory_item_id')
                ->index();
        });

        // Tambahkan warehouse_id ke outbound_orders
        Schema::table('outbound_orders', function (Blueprint $table) {
            $table->unsignedBigInteger('warehouse_id')
                ->nullable()
                ->after('inventory_item_id')
                ->index();
        });

        // Sinkronkan transaksi lama dengan warehouse SKU
        DB::table('inbound_orders')
            ->join(
                'inventory_items',
                'inbound_orders.inventory_item_id',
                '=',
                'inventory_items.id'
            )
            ->update([
                'inbound_orders.warehouse_id' =>
                    DB::raw('inventory_items.warehouse_id')
            ]);

        DB::table('outbound_orders')
            ->join(
                'inventory_items',
                'outbound_orders.inventory_item_id',
                '=',
                'inventory_items.id'
            )
            ->update([
                'outbound_orders.warehouse_id' =>
                    DB::raw('inventory_items.warehouse_id')
            ]);

        // Foreign key
        Schema::table('inbound_orders', function (Blueprint $table) {
            $table->foreign('warehouse_id')
                ->references('id')
                ->on('warehouses')
                ->restrictOnDelete();
        });

        Schema::table('outbound_orders', function (Blueprint $table) {
            $table->foreign('warehouse_id')
                ->references('id')
                ->on('warehouses')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('outbound_orders', function (Blueprint $table) {
            $table->dropForeign(['warehouse_id']);
            $table->dropColumn('warehouse_id');
        });

        Schema::table('inbound_orders', function (Blueprint $table) {
            $table->dropForeign(['warehouse_id']);
            $table->dropColumn('warehouse_id');
        });
    }
};
