
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_categories', function (Blueprint $table) {
            $table->id();
            $table->string('code', 80)->unique();
            $table->string('name', 120)->unique();
            $table->string('sku_prefix', 10)->unique();
            $table->string('status', 20)->default('Aktif');
            $table->text('description')->nullable();
            $table->timestamps();
        });

        DB::table('inventory_categories')->insert([
            [
                'code' => 'elektronik',
                'name' => 'Komponen Elektronik',
                'sku_prefix' => 'ELK',
                'status' => 'Aktif',
                'description' => 'Komponen elektronik dan perangkat pendukung.',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'code' => 'kemasan',
                'name' => 'Kemasan & Karton',
                'sku_prefix' => 'KMS',
                'status' => 'Aktif',
                'description' => 'Material kemasan dan karton.',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'code' => 'sparepart',
                'name' => 'Sparepart Mesin',
                'sku_prefix' => 'SPR',
                'status' => 'Aktif',
                'description' => 'Suku cadang mesin dan peralatan.',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'code' => 'bahan-baku',
                'name' => 'Bahan Baku',
                'sku_prefix' => 'BBK',
                'status' => 'Aktif',
                'description' => 'Material bahan baku produksi.',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_categories');
    }
};
