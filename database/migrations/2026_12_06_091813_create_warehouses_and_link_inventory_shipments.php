
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. MASTER WAREHOUSE
        Schema::create('warehouses', function (Blueprint $table) {
            $table->id();

            $table->string('warehouse_code', 40)->unique();
            $table->string('name', 150);
            $table->string('type', 40)->default('Gudang Utama');

            $table->text('address')->nullable();
            $table->string('city', 100)->nullable();

            $table->string('contact_person', 100)->nullable();
            $table->string('phone', 40)->nullable();
            $table->string('email', 120)->nullable();

            $table->unsignedInteger('capacity')->nullable();

            $table->string('status', 20)->default('Aktif');
            $table->text('description')->nullable();

            $table->timestamps();
        });

        // 2. DEFAULT WAREHOUSE
        $warehouseId = DB::table('warehouses')->insertGetId([
            'warehouse_code' => 'WH-BKS-01',
            'name' => 'Gudang Pusat Bekasi',
            'type' => 'Gudang Utama',
            'city' => 'Bekasi',
            'status' => 'Aktif',
            'description' => 'Warehouse default untuk data inventaris lama.',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // 3. HUBUNGKAN INVENTARIS DENGAN WAREHOUSE
        Schema::table('inventory_items', function (Blueprint $table) {
            $table->unsignedBigInteger('warehouse_id')
                ->nullable()
                ->after('id')
                ->index();
        });

        // Data barang lama masuk ke Gudang Pusat Bekasi
        DB::table('inventory_items')->update([
            'warehouse_id' => $warehouseId,
        ]);

        Schema::table('inventory_items', function (Blueprint $table) {
            $table->foreign('warehouse_id')
                ->references('id')
                ->on('warehouses')
                ->restrictOnDelete();
        });

        // 4. HUBUNGKAN PENGIRIMAN DENGAN WAREHOUSE
        Schema::table('shipments', function (Blueprint $table) {
            $table->unsignedBigInteger('warehouse_id')
                ->nullable()
                ->after('fleet_id')
                ->index();
        });

        // Pengiriman lama menggunakan warehouse default
        DB::table('shipments')->update([
            'warehouse_id' => $warehouseId,
        ]);

        Schema::table('shipments', function (Blueprint $table) {
            $table->foreign('warehouse_id')
                ->references('id')
                ->on('warehouses')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            $table->dropForeign(['warehouse_id']);
            $table->dropColumn('warehouse_id');
        });

        Schema::table('inventory_items', function (Blueprint $table) {
            $table->dropForeign(['warehouse_id']);
            $table->dropColumn('warehouse_id');
        });

        Schema::dropIfExists('warehouses');
    }
};
