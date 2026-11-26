<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('barangs', function (Blueprint $table) {
            $table->unsignedInteger('ukuran_ml')->nullable();
            $table->decimal('hpp', 12, 2)->nullable();
            $table->string('supplier')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('barangs', function (Blueprint $table) {
            $table->dropColumn(['ukuran_ml', 'hpp', 'supplier']);
        });
    }
};
