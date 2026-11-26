@extends('layouts.app')

@section('title', 'Edit Minuman | Smart WMS Minuman & Bar ERP')

@section('content')
<div class="w-full max-w-4xl mx-auto px-margin py-margin">
    <!-- Header -->
    <div class="flex items-center justify-between mb-margin">
        <div class="flex flex-col">
            <div class="flex items-center gap-space-xs text-body-sm text-text-muted">
                <a href="/barang" class="hover:text-secondary transition-colors">Stok Minuman</a>
                <span>/</span>
                <span class="text-text-primary font-medium">Edit Minuman</span>
            </div>
            <h1 class="font-headline-xl text-headline-xl text-text-primary mt-1 tracking-tight">Edit Data Minuman</h1>
            <p class="font-body-md text-body-md text-text-secondary mt-0.5">Perbarui spesifikasi produk, par level, dan lokasi rak cellar.</p>
        </div>
        <a href="/barang" class="inline-flex items-center gap-space-xs px-4 py-2 rounded-lg bg-canvas-subtle hover:bg-canvas-bg text-text-secondary transition-colors font-label-md text-label-md border border-border-subtle/50">
            <span class="material-symbols-outlined text-body-md">arrow_back</span>
            Kembali
        </a>
    </div>

    <!-- Edit Form Card -->
    <div class="bg-card-surface rounded-xl shadow-sm border border-border-subtle/60 overflow-hidden">
        <div class="p-space-lg bg-sidebar-surface text-on-primary flex items-center justify-between">
            <div class="flex items-center gap-space-sm">
                <span class="material-symbols-outlined text-headline-lg text-primary-fixed">edit_note</span>
                <div>
                    <h2 class="font-headline-md text-headline-md font-semibold text-on-primary">{{ $barang->nama_barang }}</h2>
                    <span class="font-body-sm text-body-sm text-primary-fixed-dim">SKU: {{ $barang->kode_barang }} • {{ $barang->kategori }}</span>
                </div>
            </div>
            <span class="px-2.5 py-1 rounded-full bg-sidebar-active text-primary-fixed font-label-sm text-label-sm border border-sidebar-border">
                {{ $barang->status_label ?? 'Aman' }}
            </span>
        </div>

        <form action="/barang/{{ $barang->id }}" method="POST" class="p-space-lg space-y-space-lg">
            @csrf
            @method('PUT')
            <input type="hidden" name="satuan" value="{{ old('satuan', $barang->satuan ?? 'Botol') }}">

            <!-- Main Info -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-space-md">
                <!-- Kode Barang / SKU -->
                <div>
                    <label class="block font-label-md text-label-md text-text-primary mb-1">Kode SKU</label>
                    <input 
                        name="kode_barang"
                        class="w-full h-10 px-3 bg-canvas-subtle font-tabular-data text-body-sm text-text-primary rounded-lg border border-border-subtle/60 focus:outline-none" 
                        type="text" 
                        value="{{ old('kode_barang', $barang->kode_barang) }}"
                        readonly
                    />
                </div>

                <!-- Nama Minuman -->
                <div>
                    <label class="block font-label-md text-label-md text-text-primary mb-1">Nama Minuman & Varian <span class="text-status-danger">*</span></label>
                    <input 
                        name="nama_barang"
                        required
                        class="w-full h-10 px-3 bg-canvas-bg rounded-lg font-body-sm text-body-sm text-text-primary focus:outline-none focus:bg-canvas-subtle border border-border-subtle/60" 
                        type="text" 
                        value="{{ old('nama_barang', $barang->nama_barang) }}"
                    />
                </div>
            </div>

            <!-- Kategori & Brand -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-space-md">
                <div>
                    <label class="block font-label-md text-label-md text-text-primary mb-1">Kategori <span class="text-status-danger">*</span></label>
                    <select name="kategori" class="w-full h-10 px-3 bg-canvas-bg rounded-lg font-body-sm text-body-sm text-text-primary focus:outline-none border border-border-subtle/60">
                        @foreach(['Spirits', 'Liqueur', 'Wine', 'Beer', 'Mixer', 'Syrup'] as $kat)
                            <option value="{{ $kat }}" {{ old('kategori', $barang->kategori) == $kat ? 'selected' : '' }}>{{ $kat }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-label-md text-label-md text-text-primary mb-1">Brand / Produsen</label>
                    <input 
                        name="keterangan"
                        class="w-full h-10 px-3 bg-canvas-bg rounded-lg font-body-sm text-body-sm text-text-primary focus:outline-none focus:bg-canvas-subtle border border-border-subtle/60" 
                        type="text" 
                        value="{{ old('keterangan', $barang->keterangan ?? $barang->brand) }}"
                    />
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-space-md">
                <div>
                    <label class="block font-label-md text-label-md text-text-primary mb-1">Pemasok Utama</label>
                    <input
                        name="supplier"
                        value="{{ old('supplier', $barang->supplier) }}"
                        class="w-full h-10 px-3 bg-canvas-bg rounded-lg font-body-sm text-body-sm text-text-primary focus:outline-none border border-border-subtle/60"
                        type="text"
                    />
                </div>
                <div>
                    <label class="block font-label-md text-label-md text-text-primary mb-1">Harga Beli / HPP (Rp)</label>
                    <input
                        name="hpp"
                        value="{{ old('hpp', $barang->hpp) }}"
                        class="w-full h-10 px-3 bg-canvas-bg rounded-lg font-body-sm text-body-sm text-text-primary focus:outline-none border border-border-subtle/60"
                        type="number"
                        min="0"
                        step="0.01"
                    />
                </div>
            </div>

            <!-- Stock & Par Level -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-space-md">
                <div>
                    <label class="block font-label-md text-label-md text-text-primary mb-1">Ukuran Botol (ml) <span class="text-status-danger">*</span></label>
                    <input
                        name="ukuran_ml"
                        required
                        min="1"
                        class="w-full h-10 px-3 bg-canvas-bg rounded-lg font-tabular-data text-body-sm text-text-primary focus:outline-none border border-border-subtle/60"
                        type="number"
                        value="{{ old('ukuran_ml', $barang->ukuran_ml) }}"
                    />
                </div>

                <div>
                    <label class="block font-label-md text-label-md text-text-primary mb-1">Par Level Minimum <span class="text-status-danger">*</span></label>
                    <div class="relative">
                        <input 
                            name="stok_minimum"
                            required
                            min="1"
                            class="w-full h-10 px-3 pr-10 bg-canvas-bg rounded-lg font-tabular-data text-body-sm text-text-primary focus:outline-none border border-border-subtle/60" 
                            type="number" 
                            value="{{ old('stok_minimum', $barang->stok_minimum) }}"
                        />
                        <span class="absolute right-3 top-1/2 -translate-y-1/2 font-label-sm text-label-sm text-text-muted">btl</span>
                    </div>
                </div>

                <div>
                    <label class="block font-label-md text-label-md text-text-primary mb-1">Lokasi Rak Cellar</label>
                    <select name="lokasi" class="w-full h-10 px-3 bg-canvas-bg rounded-lg font-body-sm text-body-sm text-text-primary focus:outline-none border border-border-subtle/60">
                        <option value="Gudang Utama" {{ old('lokasi', $barang->lokasi) == 'Gudang Utama' ? 'selected' : '' }}>Gudang Utama (Cellar B1)</option>
                        <option value="Bar Speed Rail" {{ old('lokasi', $barang->lokasi) == 'Bar Speed Rail' ? 'selected' : '' }}>Bar Speed Rail (Counter A)</option>
                        <option value="Back Bar Display" {{ old('lokasi', $barang->lokasi) == 'Back Bar Display' ? 'selected' : '' }}>Back Bar Display (VIP Lounge)</option>
                    </select>
                </div>
            </div>

            <!-- Conversion Helper Information -->
            <div class="p-4 rounded-xl bg-callout-warm-bg border border-callout-warm-border flex items-start gap-3">
                <span class="material-symbols-outlined text-headline-md text-on-tertiary-container shrink-0 mt-0.5">balance</span>
                <div>
                    <span class="font-label-md text-label-md text-text-primary block font-semibold">Kalkulasi Otomatis Cellar Standard</span>
                    <p class="font-body-sm text-body-sm text-text-secondary mt-0.5">
                        Ukuran botol standar <strong>{{ $barang->ukuran_ml ?? 700 }} ml</strong>. Total volume saat ini <strong>{{ number_format(($barang->stok ?? 0) * ($barang->ukuran_ml ?? 700), 0, ',', '.') }} ml</strong> setara dengan <strong>{{ round((($barang->stok ?? 0) * ($barang->ukuran_ml ?? 700))/70) }} Poin Valuasi</strong>.
                    </p>
                </div>
            </div>

            <!-- Footer Buttons -->
            <div class="pt-4 border-t border-border-subtle/60 flex items-center justify-end gap-space-sm">
                <a href="/barang" class="px-4 py-2 rounded-lg bg-canvas-subtle hover:bg-canvas-bg font-label-md text-label-md text-text-secondary transition-colors border border-border-subtle/40">
                    Batal
                </a>
                <button type="submit" class="inline-flex items-center gap-space-xs px-space-lg py-2 rounded-lg bg-sidebar-surface text-on-primary hover:bg-sidebar-base transition-colors font-label-md text-label-md font-semibold shadow-sm cursor-pointer">
                    <span class="material-symbols-outlined text-body-md">save</span>
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>
@endsection