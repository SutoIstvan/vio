<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chat_usage_days', function (Blueprint $table) {
            $table->id();
            $table->date('date')->unique();
            $table->unsignedInteger('answers')->default(0);
            $table->unsignedBigInteger('input_tokens')->default(0);
            // Of the input tokens, those read from the provider's cache.
            $table->unsignedBigInteger('cached_tokens')->default(0);
            $table->unsignedBigInteger('output_tokens')->default(0);
            // Millionths of a US dollar.
            $table->unsignedBigInteger('cost_micros')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chat_usage_days');
    }
};
