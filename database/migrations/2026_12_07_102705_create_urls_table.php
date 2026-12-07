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
        Schema::create('urls', function (Blueprint $table) {
            $table->id();
            $table->morphs('urlable');
            $table->string('locale', 2);
            $table->string('path');
            $table->boolean('is_primary')->default(true);
            $table->timestamps();

            $table->unique(['locale', 'path']);
            $table->index(['urlable_type', 'urlable_id', 'locale', 'is_primary']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('urls');
    }
};
