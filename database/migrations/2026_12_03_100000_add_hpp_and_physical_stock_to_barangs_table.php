<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('barangs', function (Blueprint $table) {
            $table->decimal('hpp', 15, 2)->nullable();
            $table->unsignedInteger('stok_fisik')->nullable();
            $table->timestamp('stok_fisik_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('barangs', function (Blueprint $table) {
            $table->dropColumn(['hpp', 'stok_fisik', 'stok_fisik_at']);
        });
    }
};
