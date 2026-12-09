<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')->where('role', 'staff')->update(['role' => 'bartender']);
        DB::table('users')->where('role', 'manager')->update(['role' => 'head_bar']);
        DB::table('users')->where('role', 'admin')->update(['role' => 'manajer_operasional']);

        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 30)->default('bartender')->change();
        });

        Schema::dropIfExists('recipe_ingredients');
        Schema::dropIfExists('recipes');
        Schema::dropIfExists('purchase_orders');
        Schema::dropIfExists('stock_opnames');
        Schema::dropIfExists('warehouse_settings');
        Schema::dropIfExists('point_rules');

        Schema::table('transaksi_stoks', function (Blueprint $table) {
            $table->dropConstrainedForeignId('supplier_id');
        });

        Schema::table('barangs', function (Blueprint $table) {
            $table->dropConstrainedForeignId('supplier_id');
        });

        Schema::table('barangs', function (Blueprint $table) {
            $table->dropColumn(['hpp', 'supplier']);
        });

        Schema::dropIfExists('suppliers');
    }

    public function down(): void
    {
        throw new RuntimeException('Migrasi ini menghapus tabel dan kolom secara permanen dan tidak dapat dibatalkan.');
    }
};
