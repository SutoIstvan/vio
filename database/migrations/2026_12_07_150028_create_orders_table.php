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
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            // Public order number (10001, 10002, …), set right after insert.
            $table->unsignedBigInteger('number')->nullable()->unique();
            // In the addresses of the order pages: numbers are guessable.
            $table->uuid('uuid')->unique();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('locale', 2);
            $table->string('status');
            $table->string('payment_status');
            $table->string('payment_method');
            $table->string('delivery_method');

            $table->string('first_name');
            $table->string('last_name');
            $table->string('middle_name')->nullable();
            // E.164: +380671234567.
            $table->string('phone', 16);
            $table->string('email')->nullable();
            $table->text('comment')->nullable();
            $table->boolean('do_not_call')->default(false);

            // Kopecks. Delivery is paid by the buyer to the carrier, so
            // shipping_total stays 0 for now.
            $table->unsignedInteger('subtotal');
            $table->unsignedInteger('discount_total')->default(0);
            $table->unsignedInteger('shipping_total')->default(0);
            $table->unsignedInteger('total');
            $table->string('currency', 3)->default('UAH');
            $table->foreignId('promo_code_id')->nullable()->constrained()->nullOnDelete();
            // The code itself, kept if the promo code is deleted.
            $table->string('promo_code')->nullable();

            // Nova Poshta. Refs come with the directory comboboxes (stage 4);
            // until then the buyer types the city and the branch.
            $table->string('np_city_ref', 36)->nullable();
            $table->string('np_city_name');
            $table->string('np_warehouse_ref', 36)->nullable();
            $table->string('np_warehouse_name')->nullable();
            $table->string('np_street_ref', 36)->nullable();
            $table->string('np_street_name')->nullable();
            $table->string('np_house', 20)->nullable();
            $table->string('np_flat', 20)->nullable();

            $table->string('ip', 45)->nullable();
            $table->string('user_agent', 512)->nullable();

            $table->timestamp('paid_at')->nullable();
            $table->timestamp('shipped_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index('phone');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
