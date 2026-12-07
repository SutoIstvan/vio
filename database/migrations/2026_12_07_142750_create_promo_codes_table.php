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
        Schema::create('promo_codes', function (Blueprint $table) {
            $table->id();
            // Stored uppercase; buyers may type it in any case.
            $table->string('code')->unique();
            // App\Enums\PromoCodeType: percent of the goods, or a fixed sum.
            $table->string('type');
            // Percent (1–100) or kopecks, depending on the type.
            $table->unsignedInteger('value');
            // Kopecks of goods the cart must reach for the code to apply.
            $table->unsignedInteger('min_subtotal')->nullable();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->unsignedInteger('usage_limit')->nullable();
            // Counted when an order with the code is placed.
            $table->unsignedInteger('used_count')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('promo_codes');
    }
};
