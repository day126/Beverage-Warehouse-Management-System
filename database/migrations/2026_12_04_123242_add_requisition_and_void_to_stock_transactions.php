<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('requisition_sequences', function (Blueprint $table) {
            $table->date('tanggal')->primary();
            $table->unsignedBigInteger('sequence')->default(0);
        });

        Schema::table('transaksi_stoks', function (Blueprint $table) {
            $table->string('nomor_requisition')->nullable()->unique();
            $table->foreignId('voids_transaksi_id')->nullable()->unique()->constrained('transaksi_stoks')->restrictOnDelete();
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('transaksi_stoks', function (Blueprint $table) {
            $table->dropConstrainedForeignId('voids_transaksi_id');
            $table->dropConstrainedForeignId('cancelled_by');
            $table->dropUnique(['nomor_requisition']);
            $table->dropColumn(['nomor_requisition', 'cancelled_at']);
        });

        Schema::dropIfExists('requisition_sequences');
    }
};
