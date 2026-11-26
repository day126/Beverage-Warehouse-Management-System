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
        Schema::create('warehouse_settings', function (Blueprint $table) {
            $table->id();
            $table->string('scope')->default('warehouse')->unique();
            $table->string('warehouse_name')->default('Gudang F&B');
            $table->text('address')->nullable();
            $table->string('phone', 50)->nullable();
            $table->string('email')->nullable();
            $table->unsignedInteger('default_stock_minimum')->default(3);
            $table->unsignedInteger('critical_stock_threshold')->default(2);
            $table->unsignedInteger('milliliters_per_point')->default(70);
            $table->json('locations')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('warehouse_settings');
    }
};
