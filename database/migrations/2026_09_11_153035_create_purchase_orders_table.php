<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchase_orders', function (Blueprint $table) {
            $table->id();

            $table->foreignId('barang_id')
                ->constrained('barangs')
                ->cascadeOnDelete();

            $table->date('tanggal_pesan');

            $table->unsignedInteger('jumlah_pesan');

            $table->string('satuan', 50);

            $table->string('supplier')->nullable();

            $table->text('catatan')->nullable();

            $table->string('status', 30)->default('rencana');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_orders');
    }
};