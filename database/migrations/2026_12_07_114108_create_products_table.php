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
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('type')->default('coffee');
            $table->foreignId('primary_category_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->json('name');
            $table->json('slug');
            $table->json('short_description')->nullable();
            $table->json('description')->nullable();
            $table->json('meta_title')->nullable();
            $table->json('meta_description')->nullable();

            // Coffee profile. Country, processing, brew methods and flavour
            // notes are attribute values (attribute_value_product).
            $table->json('region')->nullable();
            $table->string('farm')->nullable();
            $table->json('variety')->nullable();
            $table->unsignedSmallInteger('altitude_min')->nullable();
            $table->unsignedSmallInteger('altitude_max')->nullable();
            $table->string('roast_level')->nullable();
            $table->decimal('sca_score', 4, 2)->nullable();
            $table->unsignedTinyInteger('acidity')->nullable();
            $table->unsignedTinyInteger('body')->nullable();
            $table->unsignedTinyInteger('sweetness')->nullable();
            $table->unsignedTinyInteger('bitterness')->nullable();

            $table->boolean('is_active')->default(false);
            $table->boolean('is_featured')->default(false);
            $table->unsignedInteger('position')->default(0);
            // Lowercase text of both languages for the storefront search.
            $table->text('search_text')->nullable();
            $table->timestamps();

            $table->index(['is_active', 'position']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
