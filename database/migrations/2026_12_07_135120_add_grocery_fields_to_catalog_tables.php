<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Groceries next to coffee (chocolate, cheese, oils, pasta, tinned fish):
 * packs measured in grams or millilitres, and the food information the law
 * requires to show before an online purchase.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            // App\Enums\Unit of the variants' net quantity.
            $table->string('unit')->default('g')->after('type');

            $table->json('ingredients')->nullable();
            $table->json('allergens')->nullable();
            // Per 100 g / 100 ml: energy_kj, energy_kcal, fat, saturated_fat,
            // carbohydrates, sugars, protein, salt.
            $table->json('nutrition')->nullable();
            $table->json('storage_conditions')->nullable();
            $table->json('shelf_life')->nullable();
            $table->json('manufacturer')->nullable();
        });

        Schema::table('product_variants', function (Blueprint $table) {
            $table->renameColumn('weight_grams', 'net_quantity');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('product_variants', function (Blueprint $table) {
            $table->renameColumn('net_quantity', 'weight_grams');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['unit', 'ingredients', 'allergens', 'nutrition', 'storage_conditions', 'shelf_life', 'manufacturer']);
        });
    }
};
