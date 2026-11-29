@extends('layouts.app')

@section('title', 'Tambah Minuman | Smart WMS Minuman & Bar ERP')

@section('content')
@php
    $warehouseSetting = \App\Models\WarehouseSetting::current();
    $locations = (array) ($warehouseSetting->locations ?: \App\Models\WarehouseSetting::defaults()['locations']);
    $mlPerPoint = (int) ($warehouseSetting->milliliters_per_point ?: 70);
    $pointRules = \App\Models\PointRule::query()->orderBy('volume_ml')->get(['volume_ml', 'points']);
@endphp
<div class="w-full max-w-4xl mx-auto px-margin py-margin">
    <!-- Header -->
    <div class="flex items-center justify-between mb-margin">
        <div class="flex flex-col">
            <div class="flex items-center gap-space-xs text-body-sm text-text-muted">
                <a href="/barang" class="hover:text-secondary transition-colors">Stok Minuman</a>
                <span>/</span>
                <span class="text-text-primary font-medium">Tambah Baru</span>
            </div>
            <h1 class="font-headline-xl text-headline-xl text-text-primary mt-1 tracking-tight">Tambah Minuman Baru</h1>
            <p class="font-body-md text-body-md text-text-secondary mt-0.5">Registrasi botol inventaris baru, takaran volume, dan penentuan par level.</p>
        </div>
        <a href="/barang" class="inline-flex items-center gap-space-xs px-4 py-2 rounded-lg bg-canvas-subtle hover:bg-canvas-bg text-text-secondary transition-colors font-label-md text-label-md border border-border-subtle/50">
            <span class="material-symbols-outlined text-body-md">arrow_back</span>
            Kembali
        </a>
    </div>

    <!-- Create Form Card -->
    <div class="bg-card-surface rounded-xl shadow-sm border border-border-subtle/60 overflow-hidden">
        <div class="p-space-lg bg-sidebar-surface text-on-primary flex items-center justify-between">
            <div class="flex items-center gap-space-sm">
                <span class="material-symbols-outlined text-headline-lg text-primary-fixed">liquor</span>
                <div>
                    <h2 class="font-headline-md text-headline-md font-semibold text-on-primary">Formulir Pendaftaran Minuman</h2>
                    <span class="font-body-sm text-body-sm text-primary-fixed-dim">Registrasi inventaris cellar & kalkulasi rasio otomatis</span>
                </div>
            </div>
        </div>

        <form action="/barang" method="POST" class="p-space-lg space-y-space-lg">
            @csrf
            <input type="hidden" name="satuan" value="Botol">

            <!-- Main Info -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-space-md">
                <!-- Nama Minuman -->
                <div>
                    <label class="block font-label-md text-label-md text-text-primary mb-1">Nama Minuman & Varian <span class="text-status-danger">*</span></label>
                    <input 
                        name="nama_barang"
                        required
                        class="w-full h-10 px-3 bg-canvas-bg rounded-lg font-body-sm text-body-sm text-text-primary focus:outline-none focus:bg-canvas-subtle border border-border-subtle/60" 
                        placeholder="Contoh: Hendrick's Gin Scottish"
                        type="text" 
                        value="{{ old('nama_barang') }}"
                    />
                </div>

                <!-- Kategori -->
                <div>
                    <label class="block font-label-md text-label-md text-text-primary mb-1">Kategori <span class="text-status-danger">*</span></label>
                    <select name="kategori" class="w-full h-10 px-3 bg-canvas-bg rounded-lg font-body-sm text-body-sm text-text-primary focus:outline-none border border-border-subtle/60">
                        <option value="Spirits" {{ old('kategori', 'Spirits') === 'Spirits' ? 'selected' : '' }}>Spirits</option>
                        <option value="Liqueur">Liqueur</option>
                        <option value="Wine">Wine</option>
                        <option value="Beer">Beer</option>
                        <option value="Mixer">Mixer</option>
                        <option value="Syrup">Syrup</option>
                    </select>
                </div>
            </div>

            <!-- Brand & Supplier -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-space-md">
                <div>
                    <label class="block font-label-md text-label-md text-text-primary mb-1">Brand / Produsen</label>
                    <input 
                        name="keterangan"
                        class="w-full h-10 px-3 bg-canvas-bg rounded-lg font-body-sm text-body-sm text-text-primary focus:outline-none focus:bg-canvas-subtle border border-border-subtle/60" 
                        placeholder="Contoh: William Grant & Sons"
                        type="text" 
                        value="{{ old('keterangan') }}"
                    />
                </div>

                <div>
                    <label class="block font-label-md text-label-md text-text-primary mb-1">Pemasok Resmi (Supplier)</label>
                    <input
                        name="supplier"
                        value="{{ old('supplier') }}"
                        class="w-full h-10 px-3 bg-canvas-bg rounded-lg font-body-sm text-body-sm text-text-primary focus:outline-none border border-border-subtle/60"
                        placeholder="Nama pemasok utama"
                        type="text"
                    />
                </div>
            </div>

            <!-- Bottle Size & Points -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-space-md">
                <div>
                    <label class="block font-label-md text-label-md text-text-primary mb-1">Ukuran Botol</label>
                    <div class="relative">
                        <select 
                            id="createBottleVolumeSelect"
                            name="ukuran_ml"
                            class="w-full h-10 px-3 pr-8 bg-canvas-bg rounded-lg font-body-sm text-body-sm text-text-primary focus:outline-none border border-border-subtle/60"
                        >
                            <option selected value="700">700 ml</option>
                            <option value="750">750 ml</option>
                            <option value="1000">1.000 ml</option>
                        </select>
                        <span class="material-symbols-outlined absolute right-2.5 top-1/2 -translate-y-1/2 pointer-events-none text-body-md text-text-muted">unfold_more</span>
                    </div>
                </div>

                <div>
                    <label class="block font-label-md text-label-md text-text-primary mb-1">Poin per Botol</label>
                    <div class="relative">
                        <input 
                            id="createCalculatedPointsInput"
                            class="w-full h-10 px-3 bg-canvas-subtle font-tabular-data text-body-sm font-semibold text-secondary rounded-lg cursor-not-allowed border border-border-subtle/60" 
                            readonly 
                            type="text" 
                            value="10.0 Poin"
                        />
                        <span class="material-symbols-outlined absolute right-2.5 top-1/2 -translate-y-1/2 text-body-sm text-secondary">lock</span>
                    </div>
                </div>
            </div>

            <!-- Cost & Cost per ml -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-space-md">
                <div>
                    <label class="block font-label-md text-label-md text-text-primary mb-1">Harga Beli / HPP (Rp)</label>
                    <div class="relative">
                        <span class="absolute left-3 top-1/2 -translate-y-1/2 font-label-sm text-text-muted">Rp</span>
                        <input 
                            id="createHppInput"
                            name="hpp"
                            class="w-full h-10 pl-9 pr-3 bg-canvas-bg rounded-lg font-tabular-data text-body-sm text-text-primary focus:outline-none focus:bg-canvas-subtle border border-border-subtle/60" 
                            placeholder="750000"
                            value="{{ old('hpp') }}"
                            min="0"
                            step="0.01"
                            type="number"
                        />
                    </div>
                </div>
                <div>
                    <label class="block font-label-md text-label-md text-text-primary mb-1">Biaya / ml (Est.)</label>
                    <input 
                        id="createCostPerMlInput"
                        class="w-full h-10 px-3 bg-canvas-subtle font-tabular-data text-body-sm text-text-muted rounded-lg cursor-not-allowed border border-border-subtle/60" 
                        readonly 
                        type="text"
                        value=""
                    />
                </div>
            </div>

            <!-- Stock & Par Level & Location -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-space-md">
                <div>
                    <label class="block font-label-md text-label-md text-text-primary mb-1">Stok Awal Botol</label>
                    <div class="relative">
                        <input 
                            class="w-full h-10 px-3 pr-10 bg-canvas-subtle rounded-lg font-body-sm text-body-sm text-text-muted border border-border-subtle/60"
                            type="text"
                            value="0 (catat penerimaan melalui Barang Masuk)"
                            readonly
                        />
                    </div>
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
                            value="{{ old('stok_minimum', (int) ($warehouseSetting->default_stock_minimum ?: 3)) }}"
                        />
                        <span class="absolute right-3 top-1/2 -translate-y-1/2 font-label-sm text-label-sm text-text-muted">btl</span>
                    </div>
                </div>

                <div>
                    <label class="block font-label-md text-label-md text-text-primary mb-1">Lokasi Rak Awal</label>
                    <select name="lokasi" class="w-full h-10 px-3 bg-canvas-bg rounded-lg font-body-sm text-body-sm text-text-primary focus:outline-none border border-border-subtle/60">
                        @foreach ($locations as $location)
                            <option value="{{ $location }}" @selected(old('lokasi', $locations[0] ?? 'Gudang Utama') === $location)>
                                {{ $location }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <!-- Conversion Helper Information -->
            <div class="p-4 rounded-xl bg-callout-warm-bg border border-callout-warm-border flex items-start gap-3">
                <span class="material-symbols-outlined text-headline-md text-on-tertiary-container shrink-0 mt-0.5">balance</span>
                <div>
                    <span class="font-label-md text-label-md text-text-primary block font-semibold">Logika Poin Takaran Bar Standar</span>
                    <p class="font-body-sm text-body-sm text-text-secondary mt-0.5">
                        Setiap <strong>{{ $mlPerPoint }} ml</strong> setara dengan <strong>1 Poin</strong> berdasarkan pengaturan gudang.
                    </p>
                </div>
            </div>

            <!-- Footer Buttons -->
            <div class="pt-4 border-t border-border-subtle/60 flex items-center justify-end gap-space-sm">
                <a href="/barang" class="px-4 py-2 rounded-lg bg-canvas-subtle hover:bg-canvas-bg font-label-md text-label-md text-text-secondary transition-colors border border-border-subtle/40">
                    Batal
                </a>
                <button type="submit" class="inline-flex items-center gap-space-xs px-space-lg py-2 rounded-lg bg-sidebar-surface text-on-primary hover:bg-sidebar-base transition-colors font-label-md text-label-md font-semibold shadow-sm cursor-pointer">
                    <span class="material-symbols-outlined text-body-md">check</span>
                    Simpan Minuman
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const volSelect = document.getElementById('createBottleVolumeSelect');
        const ptsInput = document.getElementById('createCalculatedPointsInput');
        const hppInp = document.getElementById('createHppInput');
        const costPerMlInp = document.getElementById('createCostPerMlInput');

        function updateCalc() {
            const vol = parseInt(volSelect ? volSelect.value : 700, 10);
            const mlPerPoint = {{ $mlPerPoint }};
            const pointRules = @json($pointRules->pluck('points', 'volume_ml'));
            if (ptsInput) {
                const rulePoints = pointRules[String(vol)];
                ptsInput.value = (rulePoints !== undefined ? Number(rulePoints) : vol / mlPerPoint).toFixed(1) + ' Poin';
            }

            if (hppInp && costPerMlInp) {
                const raw = parseFloat(hppInp.value) || 0;
                if (vol > 0 && raw > 0) {
                    costPerMlInp.value = 'Rp ' + Number((raw / vol).toFixed(1)).toLocaleString('id-ID') + ' / ml';
                } else {
                    costPerMlInp.value = '';
                }
            }
        }

        if (volSelect) volSelect.addEventListener('change', updateCalc);
        if (hppInp) hppInp.addEventListener('input', updateCalc);
        updateCalc();
    });
</script>
@endpush