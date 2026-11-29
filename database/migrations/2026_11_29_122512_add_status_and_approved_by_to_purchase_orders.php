<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table('purchase_orders')->where('status', 'rencana')->update(['status' => 'draft']);

        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->foreignId('approved_by')->nullable()->after('status')
                ->constrained('users')->nullOnDelete();
        });

        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->enum('status', ['draft', 'approved', 'received'])->default('draft')->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('purchase_orders')
            ->whereIn('status', ['approved', 'received'])
            ->update(['status' => 'rencana']);

        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('approved_by');
        });

        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->enum('status', ['rencana'])->default('rencana')->change();
        });
    }
};
