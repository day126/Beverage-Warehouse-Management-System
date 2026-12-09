@extends('layouts.app')

@section('title', 'Barang Keluar | BevWMS')

@section('content')
<div class="w-full max-w-3xl mx-auto px-margin py-margin">
    <!-- Header -->
    <div class="flex items-center justify-between mb-margin">
        <div class="flex flex-col">
            <div class="flex items-center gap-space-xs text-body-sm text-text-muted">
                <a href="/transaksi" class="hover:text-secondary transition-colors">Transaksi</a>
                <span>/</span>
                <span class="text-text-primary font-medium">Barang Keluar</span>
            </div>
            <h1 class="font-headline-xl text-headline-xl text-text-primary mt-1 tracking-tight">Pengeluaran Minuman (Bar Issue)</h1>
            <p class="font-body-md text-body-md text-text-secondary mt-0.5">Catat botol yang dipindahkan dari gudang utama ke station bar operasional.</p>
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
                <span class="material-symbols-outlined text-headline-lg text-secondary-fixed">output</span>
                <div>
                    <h2 class="font-headline-md text-headline-md font-semibold text-on-primary">Form Mutasi Pengeluaran</h2>
                    <span class="font-body-sm text-body-sm text-primary-fixed-dim">Pengurangan stok cellar & pemindahan ke station bar</span>
                </div>
            </div>
        </div>

        <form action="/transaksi/keluar" method="POST" class="p-space-lg space-y-space-md">
            @csrf
            <input type="hidden" name="submission_token" value="{{ $submissionToken }}">

            <!-- Beverage Select -->
            <div>
                <label class="block font-label-md text-label-md text-text-primary mb-1">Pilih Minuman yang Dikeluarkan <span class="text-status-danger">*</span></label>
                <select name="barang_id" required class="w-full h-10 px-3 bg-canvas-bg rounded-lg font-body-sm text-body-sm text-text-primary focus:outline-none border border-border-subtle/60">
                    <option value="">-- Pilih Minuman --</option>
                    @foreach($barangs as $b)
                        <option value="{{ $b->id }}" @selected((int) old('barang_id') === $b->id)>{{ $b->nama_barang }} (Stok tersedia: {{ $b->stok }} btl)</option>
                    @endforeach
                </select>
            </div>

            <!-- Jumlah & Tanggal -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-space-md">
                <div>
                    <label class="block font-label-md text-label-md text-text-primary mb-1">Jumlah Botol Dikeluarkan <span class="text-status-danger">*</span></label>
                    <div class="relative">
                        <input name="jumlah" required min="1" type="number" value="{{ old('jumlah', 1) }}" class="w-full h-10 px-3 pr-10 bg-canvas-bg rounded-lg font-tabular-data text-body-sm text-text-primary focus:outline-none border border-border-subtle/60"/>
                        <span class="absolute right-3 top-1/2 -translate-y-1/2 font-label-sm text-label-sm text-text-muted">btl</span>
                    </div>
                </div>

                <div>
                    <label class="block font-label-md text-label-md text-text-primary mb-1">Tanggal Pengeluaran <span class="text-status-danger">*</span></label>
                    <input name="tanggal" required type="date" max="{{ now()->toDateString() }}" value="{{ old('tanggal', now()->toDateString()) }}" class="w-full h-10 px-3 bg-canvas-bg rounded-lg font-body-sm text-body-sm text-text-primary focus:outline-none border border-border-subtle/60"/>
                </div>
            </div>

            <!-- Station Tujuan & PIC -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-space-md">
                <div>
                    <label class="block font-label-md text-label-md text-text-primary mb-1">Station Bar Tujuan / Divisi</label>
                    <select name="divisi" class="w-full h-10 px-3 bg-canvas-bg rounded-lg font-body-sm text-body-sm text-text-primary focus:outline-none border border-border-subtle/60">
                        @foreach(['Bar Speed Rail (Counter A)', 'Back Bar Display (VIP Lounge)', 'Poolside Bar', 'Event / Banquet'] as $divisi)
                            <option value="{{ $divisi }}" @selected(old('divisi') === $divisi)>{{ $divisi }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block font-label-md text-label-md text-text-primary mb-1">Diambil Oleh (Bartender / Staff)</label>
                    <input name="diambil_oleh" type="text" value="{{ old('diambil_oleh') }}" placeholder="Contoh: Budi Santoso (Head Bartender)" class="w-full h-10 px-3 bg-canvas-bg rounded-lg font-body-sm text-body-sm text-text-primary focus:outline-none border border-border-subtle/60"/>
                </div>
            </div>

            <div>
                <p class="font-body-sm text-body-sm text-text-secondary">Nomor requisition dibuat otomatis setelah transaksi disimpan.</p>
                <label class="block font-label-md text-label-md text-text-primary mb-1">Referensi tambahan (opsional)</label>
                <input name="referensi" type="text" value="{{ old('referensi') }}" class="w-full h-10 px-3 bg-canvas-bg rounded-lg font-body-sm text-body-sm text-text-primary focus:outline-none border border-border-subtle/60"/>
            </div>

            <!-- Keterangan -->
            <div>
                <label class="block font-label-md text-label-md text-text-primary mb-1">Catatan Tambahan</label>
                <textarea name="keterangan" rows="3" placeholder="Restock shift malam, cocktail testing, dsb..." class="w-full p-3 bg-canvas-bg rounded-lg font-body-sm text-body-sm text-text-primary focus:outline-none border border-border-subtle/60">{{ old('keterangan') }}</textarea>
            </div>

            <!-- Footer Buttons -->
            <div class="pt-4 border-t border-border-subtle/60 flex items-center justify-end gap-space-sm">
                <a href="/transaksi" class="px-4 py-2 rounded-lg bg-canvas-subtle hover:bg-canvas-bg font-label-md text-label-md text-text-secondary transition-colors border border-border-subtle/40">
                    Batal
                </a>
                <button type="submit" class="inline-flex items-center gap-space-xs px-space-lg py-2 rounded-lg bg-sidebar-surface text-on-primary hover:bg-sidebar-base transition-colors font-label-md text-label-md font-semibold shadow-sm cursor-pointer">
                    <span class="material-symbols-outlined text-body-md">check</span>
                    Keluarkan Minuman
                </button>
            </div>
        </form>
    </div>
</div>
@endsection