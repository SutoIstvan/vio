<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Nova Poshta branches and parcel lockers (np:sync-directory).
        Schema::create('np_warehouses', function (Blueprint $table) {
            $table->string('ref', 36)->primary();
            $table->string('city_ref', 36);
            // App\Enums\NpWarehouseType: branch | postomat.
            $table->string('type', 16);
            $table->string('number', 16);
            // "Відділення №1: вул. Пирогівський шлях, 135".
            $table->string('name_uk');
            $table->string('name_ru');
            $table->string('short_address_uk')->nullable();
            $table->string('short_address_ru')->nullable();
            $table->string('search', 1000);
            // Heaviest parcel accepted, kg; null when not limited.
            $table->unsignedSmallInteger('max_weight_kg')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->json('schedule')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('synced_at')->nullable();
            $table->timestamps();

            $table->index(['city_ref', 'type', 'is_active']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('np_warehouses');
    }
};
