<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Goods on order: packs the shop doesn't have on the shelf but brings
 * from the supplier for the buyer.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            // The order this one was split from: the buyer had the goods in
            // stock sent at once and the goods on order later, in this order.
            $table->foreignId('parent_id')->nullable()->after('uuid')->constrained('orders')->nullOnDelete();
            // Days the goods on order may take at most, as promised when placed.
            $table->unsignedSmallInteger('backorder_days')->nullable()->after('do_not_call');
        });

        Schema::table('order_items', function (Blueprint $table) {
            // Not on the shelf when ordered: brought from the supplier, and
            // its price and availability are confirmed by phone.
            $table->boolean('is_backorder')->default(false)->after('quantity');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropColumn('is_backorder');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('parent_id');
            $table->dropColumn('backorder_days');
        });
    }
};
