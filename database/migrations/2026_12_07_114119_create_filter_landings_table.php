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
        Schema::create('filter_landings', function (Blueprint $table) {
            $table->id();
            // Restrict: landings own addresses, so they are deleted through
            // Eloquent (see Category / AttributeValue) to free those rows.
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->foreignId('attribute_value_id')->constrained()->restrictOnDelete();
            $table->json('h1');
            $table->json('slug');
            $table->json('description')->nullable();
            $table->json('seo_text')->nullable();
            $table->json('meta_title')->nullable();
            $table->json('meta_description')->nullable();
            $table->boolean('is_active')->default(false);
            $table->timestamps();

            $table->unique(['category_id', 'attribute_value_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('filter_landings');
    }
};
