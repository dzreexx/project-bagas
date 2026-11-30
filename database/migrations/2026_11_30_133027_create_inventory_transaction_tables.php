<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assembly_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('transaction_number', 60)->unique();

            $table->foreignId('product_item_id')
                ->constrained('inventory_items')
                ->restrictOnDelete();

            $table->string('product_sku_snapshot', 60);
            $table->string('product_name_snapshot', 200);
            $table->string('product_brand_snapshot', 100)->nullable();

            $table->unsignedInteger('quantity');
            $table->string('unit', 30);

            $table->decimal('total_component_cost', 15, 2)->default(0);
            $table->string('status', 20)->default('posted');
            $table->text('notes')->nullable();

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('posted_at')->nullable();
            $table->timestamps();

            $table->index(['product_item_id', 'created_at']);
        });

        Schema::create('assembly_transaction_items', function (Blueprint $table) {
            $table->id();

            $table->foreignId('assembly_transaction_id')
                ->constrained('assembly_transactions')
                ->cascadeOnDelete();

            $table->foreignId('component_item_id')
                ->constrained('inventory_items')
                ->restrictOnDelete();

            $table->string('sku_snapshot', 60);
            $table->string('name_snapshot', 200);
            $table->string('brand_snapshot', 100)->nullable();

            $table->unsignedInteger('quantity');
            $table->string('unit', 30);

            $table->decimal('hpp_snapshot', 15, 2)->default(0);
            $table->decimal('total_cost', 15, 2)->default(0);

            $table->timestamps();
            $table->index('component_item_id');
        });

        Schema::create('scrap_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('transaction_number', 60)->unique();

            $table->foreignId('inventory_item_id')
                ->constrained('inventory_items')
                ->restrictOnDelete();

            $table->string('sku_snapshot', 60);
            $table->string('name_snapshot', 200);
            $table->string('brand_snapshot', 100)->nullable();

            $table->unsignedInteger('quantity');
            $table->string('unit', 30);
            $table->string('reason', 100);
            $table->text('description')->nullable();

            $table->string('status', 20)->default('pending');

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('reviewed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_notes')->nullable();
            $table->timestamp('posted_at')->nullable();

            $table->timestamps();
            $table->index(['status', 'created_at']);
        });

        Schema::create('return_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('transaction_number', 60)->unique();

            $table->string('return_type', 20);

            $table->foreignId('inventory_item_id')
                ->constrained('inventory_items')
                ->restrictOnDelete();

            $table->string('sku_snapshot', 60);
            $table->string('name_snapshot', 200);
            $table->string('brand_snapshot', 100)->nullable();

            $table->unsignedInteger('quantity');
            $table->string('unit', 30);
            $table->string('partner_name', 150);
            $table->string('reason', 100);

            $table->string('condition_status', 30)
                ->default('belum_diperiksa');

            $table->text('description')->nullable();
            $table->string('status', 30)->default('pending_inspection');

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('reviewed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_notes')->nullable();
            $table->timestamp('posted_at')->nullable();

            $table->timestamps();
            $table->index(['return_type', 'status', 'created_at']);
        });

        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();

            $table->foreignId('inventory_item_id')
                ->constrained('inventory_items')
                ->restrictOnDelete();

            $table->string('movement_type', 40);
            $table->string('direction', 3);

            $table->unsignedInteger('quantity');
            $table->unsignedInteger('balance_before');
            $table->unsignedInteger('balance_after');

            $table->string('reference_type', 60)->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->string('reference_number', 60)->nullable();

            $table->string('brand_snapshot', 100)->nullable();
            $table->text('notes')->nullable();

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            $table->index(['inventory_item_id', 'created_at']);
            $table->index(['reference_type', 'reference_id']);
        });

        // Saldo awal untuk SKU yang sudah memiliki stok.
        $now = now();

        DB::table('inventory_items')
            ->where('stock', '>', 0)
            ->orderBy('id')
            ->get()
            ->each(function ($item) use ($now) {
                DB::table('stock_movements')->insert([
                    'inventory_item_id' => $item->id,
                    'movement_type' => 'opening_balance',
                    'direction' => 'IN',
                    'quantity' => $item->stock,
                    'balance_before' => 0,
                    'balance_after' => $item->stock,
                    'reference_type' => 'InventoryItem',
                    'reference_id' => $item->id,
                    'reference_number' => $item->sku_code,
                    'brand_snapshot' => $item->brand ?? null,
                    'notes' => 'Saldo awal saat stock ledger diaktifkan',
                    'created_by' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('return_transactions');
        Schema::dropIfExists('scrap_transactions');
        Schema::dropIfExists('assembly_transaction_items');
        Schema::dropIfExists('assembly_transactions');
    }
};