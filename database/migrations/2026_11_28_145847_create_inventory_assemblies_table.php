<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_assemblies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_item_id')->constrained('inventory_items')->cascadeOnDelete();
            $table->foreignId('component_item_id')->constrained('inventory_items')->cascadeOnDelete();
            $table->unsignedInteger('quantity_required')->default(1);
            $table->string('notes')->nullable();
            $table->timestamps();

            $table->unique(['parent_item_id', 'component_item_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_assemblies');
    }
};