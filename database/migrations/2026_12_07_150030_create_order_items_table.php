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
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            // Null once the pack is deleted from the catalog; the snapshot below stays.
            $table->foreignId('product_variant_id')->nullable()->constrained()->nullOnDelete();
            // What was bought, as it was named at the moment of the order.
            $table->json('product_name');
            $table->string('sku');
            $table->string('size_label')->nullable();
            $table->json('grind_name')->nullable();
            // Kopecks.
            $table->unsignedInteger('unit_price');
            $table->unsignedSmallInteger('quantity');
            $table->unsignedInteger('total');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('order_items');
    }
};
