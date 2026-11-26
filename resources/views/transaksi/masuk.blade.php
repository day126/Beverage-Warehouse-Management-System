@extends('layouts.app')

@section('title', 'Barang Masuk | Smart WMS Minuman & Bar ERP')

@section('content')
<div class="w-full max-w-3xl mx-auto px-margin py-margin">
    <!-- Header -->
    <div class="flex items-center justify-between mb-margin">
        <div class="flex flex-col">
            <div class="flex items-center gap-space-xs text-body-sm text-text-muted">
                <a href="/transaksi" class="hover:text-secondary transition-colors">Transaksi</a>
                <span>/</span>
                <span class="text-text-primary font-medium">Barang Masuk</span>
            </div>
            <h1 class="font-headline-xl text-headline-xl text-text-primary mt-1 tracking-tight">Penerimaan Barang Masuk</h1>
            <p class="font-body-md text-body-md text-text-secondary mt-0.5">Catat botol minuman yang diterima dari pemasok resmi ke inventaris gudang.</p>
        </div>
        <a href="/transaksi" class="inline-flex items-center gap-space-xs px-4 py-2 rounded-lg bg-canvas-subtle hover:bg-canvas-bg text-text-secondary font-label-md text-label-md transition-colors border border-border-subtle/50">
            <span class="material-symbols-outlined text-body-md">arrow_back</span>
            Kembali
        </a>
    </div>

    <!-- Form Card -->
    <div class="bg-card-surface rounded-xl shadow-sm border border-border-subtle/60 overflow-hidden">
        <div class="p-space-lg bg-sidebar-surface text-on-primary flex items-center justify-between">
            <div class="flex items-center gap-space-sm">
                <span class="material-symbols-outlined text-headline-lg text-secondary-fixed">input</span>
                <div>
                    <h2 class="font-headline-md text-headline-md font-semibold text-on-primary">Form Penerimaan Minuman</h2>
                    <span class="font-body-sm text-body-sm text-primary-fixed-dim">Penambahan stok botol fisik & volume ml</span>
                </div>
            </div>
        </div>

        <form action="/transaksi/masuk" method="POST" class="p-space-lg space-y-space-md">
            @csrf
            <input type="hidden" name="submission_token" value="{{ $submissionToken }}">

            <!-- Beverage Select -->
            <div>
                <label class="block font-label-md text-label-md text-text-primary mb-1">Pilih Minuman <span class="text-status-danger">*</span></label>
                <select name="barang_id" required class="w-full h-10 px-3 bg-canvas-bg rounded-lg font-body-sm text-body-sm text-text-primary focus:outline-none border border-border-subtle/60">
                    <option value="">-- Pilih Minuman yang Diterima --</option>
                    @foreach($barangs as $b)
                        <option value="{{ $b->id }}">{{ $b->nama_barang }} (Stok saat ini: {{ $b->stok }} btl)</option>
                    @endforeach
                </select>
            </div>

            <!-- Jumlah & Tanggal -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-space-md">
                <div>
                    <label class="block font-label-md text-label-md text-text-primary mb-1">Jumlah Botol Diterima <span class="text-status-danger">*</span></label>
                    <div class="relative">
                        <input name="jumlah" required min="1" type="number" value="1" class="w-full h-10 px-3 pr-10 bg-canvas-bg rounded-lg font-tabular-data text-body-sm text-text-primary focus:outline-none border border-border-subtle/60"/>
                        <span class="absolute right-3 top-1/2 -translate-y-1/2 font-label-sm text-label-sm text-text-muted">btl</span>
                    </div>
                </div>

                <div>
                    <label class="block font-label-md text-label-md text-text-primary mb-1">Tanggal Penerimaan <span class="text-status-danger">*</span></label>
                    <input name="tanggal" required type="date" value="{{ date('Y-m-d') }}" class="w-full h-10 px-3 bg-canvas-bg rounded-lg font-body-sm text-body-sm text-text-primary focus:outline-none border border-border-subtle/60"/>
                </div>
            </div>

            <!-- Supplier & Referensi -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-space-md">
                <div>
                    <label class="block font-label-md text-label-md text-text-primary mb-1">Supplier</label>
                    <select name="supplier_id" class="w-full h-10 px-3 bg-canvas-bg rounded-lg font-body-sm text-body-sm text-text-primary focus:outline-none border border-border-subtle/60">
                        <option value="">-- Pilih supplier (opsional) --</option>
                        @foreach($suppliers as $supplier)
                            <option value="{{ $supplier->id }}" @selected(old('supplier_id') == $supplier->id)>{{ $supplier->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block font-label-md text-label-md text-text-primary mb-1">Nomor Referensi / Surat Jalan</label>
                    <input name="referensi" type="text" placeholder="PO-2025-0429 / SJ-081" class="w-full h-10 px-3 bg-canvas-bg rounded-lg font-body-sm text-body-sm text-text-primary focus:outline-none border border-border-subtle/60"/>
                </div>
            </div>

            <!-- Keterangan -->
            <div>
                <label class="block font-label-md text-label-md text-text-primary mb-1">Catatan Tambahan</label>
                <textarea name="keterangan" rows="3" placeholder="Informasi batch, kondisi botol, atau catatan inspeksi..." class="w-full p-3 bg-canvas-bg rounded-lg font-body-sm text-body-sm text-text-primary focus:outline-none border border-border-subtle/60"></textarea>
            </div>

            <!-- Footer Buttons -->
            <div class="pt-4 border-t border-border-subtle/60 flex items-center justify-end gap-space-sm">
                <a href="/transaksi" class="px-4 py-2 rounded-lg bg-canvas-subtle hover:bg-canvas-bg font-label-md text-label-md text-text-secondary transition-colors border border-border-subtle/40">
                    Batal
                </a>
                <button type="submit" class="inline-flex items-center gap-space-xs px-space-lg py-2 rounded-lg bg-sidebar-surface text-on-primary hover:bg-sidebar-base transition-colors font-label-md text-label-md font-semibold shadow-sm cursor-pointer">
                    <span class="material-symbols-outlined text-body-md">check</span>
                    Simpan Barang Masuk
                </button>
            </div>
        </form>
    </div>
</div>
@endsection