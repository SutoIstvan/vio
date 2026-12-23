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
        Schema::table('orders', function (Blueprint $table) {
            // The Nova Poshta waybill (ТТН): its number and API ref.
            $table->string('ttn', 20)->nullable()->after('np_flat');
            $table->string('ttn_ref', 36)->nullable()->after('ttn');
            // What Nova Poshta charges for the delivery (from the waybill), kopecks.
            $table->unsignedInteger('np_delivery_cost')->nullable()->after('ttn_ref');
            // Last tracking result (np:track).
            $table->unsignedSmallInteger('np_status_code')->nullable()->after('np_delivery_cost');
            $table->string('np_status_text')->nullable()->after('np_status_code');
            $table->timestamp('np_status_updated_at')->nullable()->after('np_status_text');
            // The registry (реєстр) the waybill was handed over with.
            $table->string('np_scan_sheet_ref', 36)->nullable()->after('np_status_updated_at');
            $table->string('np_scan_sheet_number', 20)->nullable()->after('np_scan_sheet_ref');

            $table->index('ttn');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['ttn']);
            $table->dropColumn([
                'ttn',
                'ttn_ref',
                'np_delivery_cost',
                'np_status_code',
                'np_status_text',
                'np_status_updated_at',
                'np_scan_sheet_ref',
                'np_scan_sheet_number',
            ]);
        });
    }
};
