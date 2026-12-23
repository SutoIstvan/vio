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
        // A local copy of the Nova Poshta city directory (np:sync-directory),
        // so the checkout combobox answers instantly in both languages.
        Schema::create('np_cities', function (Blueprint $table) {
            $table->string('ref', 36)->primary();
            $table->string('name_uk');
            $table->string('name_ru');
            $table->string('area_uk')->nullable();
            $table->string('area_ru')->nullable();
            // "місто", "село", "смт".
            $table->string('type_uk')->nullable();
            $table->string('type_ru')->nullable();
            // Both names in lower case: SQLite's LIKE ignores case for Latin only.
            $table->string('search', 600);
            // Branches and parcel lockers: big cities come first in suggestions.
            $table->unsignedInteger('warehouses_count')->default(0);
            // Gone from the directory: kept for old orders, not offered.
            $table->boolean('is_active')->default(true);
            $table->timestamp('synced_at')->nullable();
            $table->timestamps();

            $table->index(['is_active', 'warehouses_count']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('np_cities');
    }
};
