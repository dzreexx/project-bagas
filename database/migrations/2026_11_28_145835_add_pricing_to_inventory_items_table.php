<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inventory_items', function (Blueprint $table) {
            if (!Schema::hasColumn('inventory_items', 'hpp')) {
                $table->decimal('hpp', 15, 2)->default(0)->after('unit');
            }
            if (!Schema::hasColumn('inventory_items', 'selling_price')) {
                $table->decimal('selling_price', 15, 2)->default(0)->after('hpp');
            }
        });
    }

    public function down(): void
    {
        Schema::table('inventory_items', function (Blueprint $table) {
            $table->dropColumn(['hpp', 'selling_price']);
        });
    }
};