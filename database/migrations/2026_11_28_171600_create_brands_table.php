<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('brands', function (Blueprint $table) {
            $table->id();
            $table->string('brand_code', 40)->unique();
            $table->string('name', 100)->unique();
            $table->string('company_name', 150)->nullable();
            $table->string('pic_name', 100)->nullable();
            $table->string('pic_Contact', 60)->nullable();
            $table->string('email', 120)->nullable();
            $table->string('origin_country', 80)->default('Indonesia');
            $table->string('status', 30)->default('Aktif'); // Aktif / Nonaktif
            $table->text('description')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('brands');
    }
};
