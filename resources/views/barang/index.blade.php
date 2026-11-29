@extends('layouts.app')

@section('title', 'Stok Minuman | Smart WMS Minuman & Bar ERP')

@section('content')
@php
    $warehouseSetting = \App\Models\WarehouseSetting::current();
    $locations = (array) ($warehouseSetting->locations ?: \App\Models\WarehouseSetting::defaults()['locations']);
    $mlPerPoint = (int) ($warehouseSetting->milliliters_per_point ?: 70);
    $pointRules = \App\Models\PointRule::query()->orderBy('volume_ml')->get(['volume_ml', 'points']);
    $points700 = (float) (\App\Models\PointRule::query()->where('volume_ml', 700)->value('points') ?? (700 / max(1, $mlPerPoint)));
@endphp
<div class="w-full px-margin py-margin">
    <div class="flex flex-col w-full">
        <!-- Top Level Stats / Quick Ratio Banner -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-gutter mb-margin">
            <!-- Total Botol Fisik -->
            <div class="bg-card-surface rounded-xl p-space-md shadow-sm flex items-center justify-between border border-border-subtle/50">
                <div class="flex flex-col">
                    <span class="font-label-sm text-label-sm text-text-muted uppercase tracking-wider">Total Botol Fisik</span>
                    <div class="flex items-baseline gap-space-xs mt-space-xs">
                        <span class="font-metric-stat text-metric-stat text-text-primary" id="kpiTotalBotol">{{ $totalBotol }}</span>
                        <span class="font-label-sm text-label-sm text-text-secondary">btl aktif</span>
                    </div>
                    <span class="font-body-sm text-body-sm text-status-safe flex items-center gap-1 mt-1">
                        <span class="material-symbols-outlined text-body-sm">inventory_2</span> {{ $totalBarang }} SKU terdaftar
                    </span>
                </div>
                <div class="w-11 h-11 rounded-lg bg-status-safe-bg text-secondary flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-space-lg">liquor</span>
                </div>
            </div>

            <!-- Volume Cairan Total -->
            <div class="bg-card-surface rounded-xl p-space-md shadow-sm flex items-center justify-between border border-border-subtle/50">
                <div class="flex flex-col">
                    <span class="font-label-sm text-label-sm text-text-muted uppercase tracking-wider">Volume Cairan Total</span>
                    <div class="flex items-baseline gap-space-xs mt-space-xs">
                        <span class="font-metric-stat text-metric-stat text-text-primary" id="kpiTotalVolume">{{ number_format($totalVolume, 0, ',', '.') }}</span>
                        <span class="font-label-sm text-label-sm text-text-secondary">ml</span>
                    </div>
                    <span class="font-body-sm text-body-sm text-text-secondary flex items-center gap-1 mt-1">
                        <span class="material-symbols-outlined text-body-sm">swap_vert</span> Masuk {{ $totalBarangMasuk }} · Keluar {{ $totalBarangKeluar }} btl
                    </span>
                </div>
                <div class="w-11 h-11 rounded-lg bg-surface-container text-primary flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-space-lg">science</span>
                </div>
            </div>

            <!-- Saldo Poin Valuasi -->
            <div class="bg-card-surface rounded-xl p-space-md shadow-sm flex items-center justify-between border border-border-subtle/50">
                <div class="flex flex-col">
                    <span class="font-label-sm text-label-sm text-text-muted uppercase tracking-wider">Saldo Poin Valuasi</span>
                    <div class="flex items-baseline gap-space-xs mt-space-xs">
                        <span class="font-metric-stat text-metric-stat text-text-primary" id="kpiTotalPoin">{{ number_format($totalPoin, 0, ',', '.') }}</span>
                        <span class="font-label-sm text-label-sm text-text-secondary">pts</span>
                    </div>
                    <span class="font-body-sm text-body-sm text-on-tertiary-container flex items-center gap-1 mt-1">
                        <span class="material-symbols-outlined text-body-sm">token</span> Rasio: 70ml / 1 pt
                    </span>
                </div>
                <div class="w-11 h-11 rounded-lg bg-callout-warm-bg text-on-tertiary-container flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-space-lg">award_star</span>
                </div>
            </div>

            <!-- Nilai Buku Inventaris -->
            <div class="bg-card-surface rounded-xl p-space-md shadow-sm flex items-center justify-between border border-border-subtle/50">
                <div class="flex flex-col">
                    <span class="font-label-sm text-label-sm text-text-muted uppercase tracking-wider">Nilai Buku Inventaris</span>
                    <div class="flex items-baseline gap-space-xs mt-space-xs">
                        <span class="font-metric-stat text-metric-stat text-text-primary" id="kpiTotalNilai">
                            Rp {{ number_format($totalNilai / 1000000, 2, ',', '.') }}M
                        </span>
                    </div>
                    <span class="font-body-sm text-body-sm text-status-warning flex items-center gap-1 mt-1">
                        <span class="material-symbols-outlined text-body-sm">warning</span> {{ $menjelangParCount }} SKU Menjelang Par
                    </span>
                </div>
                <div class="w-11 h-11 rounded-lg bg-status-warning-bg text-status-warning flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-space-lg">account_balance_wallet</span>
                </div>
            </div>
        </div>

        <!-- Header View -->
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-space-md mb-margin">
            <div>
                <div class="flex items-center gap-space-xs">
                    <span class="px-space-xs py-0.5 rounded bg-primary-fixed text-on-primary-fixed font-label-sm text-label-sm uppercase tracking-wide">CELLAR AUDIT v2.4</span>
                    <span class="font-body-sm text-body-sm text-text-muted">Sinkronisasi Real-Time</span>
                </div>
                <h1 class="font-headline-xl text-headline-xl text-text-primary mt-1 tracking-tight">Stok Minuman</h1>
                <p class="font-body-md text-body-md text-text-secondary mt-0.5">Kelola stok minuman berdasarkan botol, volume (ml), dan poin konversi real-time.</p>
            </div>
            <div class="flex items-center gap-space-sm self-start md:self-auto">
                <div class="hidden lg:flex items-center gap-space-xs bg-canvas-subtle px-space-md py-space-xs rounded-lg text-text-secondary border border-border-subtle/60">
                    <span class="material-symbols-outlined text-headline-md text-secondary">calculate</span>
                    <span class="font-label-sm text-label-sm">Aturan 700ml: <span class="text-text-primary font-tabular-data">{{ number_format($points700, 1, ',', '.') }} Poin</span></span>
                </div>
                @can('manage-master-data')
                    <button
                        class="inline-flex items-center gap-space-xs px-space-lg py-2 rounded-lg bg-sidebar-surface text-on-primary hover:bg-sidebar-base transition-all shadow-sm active:scale-95 cursor-pointer"
                        id="openAddDrawerBtn"
                        type="button"
                    >
                        <span class="material-symbols-outlined text-body-lg">add_circle</span>
                        <span class="font-label-md text-label-md font-semibold">+ Tambah Minuman</span>
                    </button>
                @endcan
            </div>
        </div>

        <!-- Filter & Action Ribbon -->
        <div class="bg-card-surface rounded-xl p-space-md shadow-sm mb-margin border border-border-subtle/50">
            <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-space-md">
                <!-- Search and Dropdowns -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-space-sm flex-1">
                    <!-- Search Input -->
                    <div class="relative">
                        <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-body-lg text-text-muted">search</span>
                        <input 
                            id="tableSearchInput"
                            class="w-full h-10 pl-9 pr-3 bg-canvas-bg rounded-lg font-body-sm text-body-sm text-text-primary placeholder:text-text-muted focus:outline-none focus:bg-canvas-subtle transition-all" 
                            placeholder="Cari minuman, SKU, brand..." 
                            type="text"
                            value="{{ request('search') }}"
                        />
                    </div>

                    <!-- Category Select -->
                    <div class="relative">
                        <select 
                            id="categoryFilterSelect"
                            class="w-full h-10 px-3 pr-8 bg-canvas-bg rounded-lg font-body-sm text-body-sm text-text-primary appearance-none focus:outline-none cursor-pointer"
                        >
                            <option value="">Semua Kategori</option>
                            <option value="Spirits" {{ request('kategori') == 'Spirits' ? 'selected' : '' }}>Spirits (Gin, Rum, Vodka, Tequila)</option>
                            <option value="Liqueur" {{ request('kategori') == 'Liqueur' ? 'selected' : '' }}>Liqueur (Triple Sec, Amaretto)</option>
                            <option value="Wine" {{ request('kategori') == 'Wine' ? 'selected' : '' }}>Wine (Red, White, Sparkling)</option>
                            <option value="Beer" {{ request('kategori') == 'Beer' ? 'selected' : '' }}>Beer / Craft</option>
                            <option value="Mixer" {{ request('kategori') == 'Mixer' ? 'selected' : '' }}>Mixer & Soda</option>
                            <option value="Syrup" {{ request('kategori') == 'Syrup' ? 'selected' : '' }}>Artisan Syrup</option>
                        </select>
                        <span class="material-symbols-outlined absolute right-2.5 top-1/2 -translate-y-1/2 pointer-events-none text-body-md text-text-muted">unfold_more</span>
                    </div>

                    <!-- Location Select -->
                    <div class="relative">
                        <select 
                            id="locationFilterSelect"
                            class="w-full h-10 px-3 pr-8 bg-canvas-bg rounded-lg font-body-sm text-body-sm text-text-primary appearance-none focus:outline-none cursor-pointer"
                        >
                            <option value="">Semua Lokasi</option>
                            @foreach ($locations as $location)
                                <option value="{{ $location }}" @selected(request('lokasi') === $location)>
                                    {{ $location }}
                                </option>
                            @endforeach
                        </select>
                        <span class="material-symbols-outlined absolute right-2.5 top-1/2 -translate-y-1/2 pointer-events-none text-body-md text-text-muted">unfold_more</span>
                    </div>

                    <!-- Status Select -->
                    <div class="relative">
                        <select 
                            id="statusFilterSelect"
                            class="w-full h-10 px-3 pr-8 bg-canvas-bg rounded-lg font-body-sm text-body-sm text-text-primary appearance-none focus:outline-none cursor-pointer"
                        >
                            <option value="">Status Stok: Semua</option>
                            <option value="Aman" {{ strtolower(request('status')) == 'aman' ? 'selected' : '' }}>Aman (≥ Par Level)</option>
                            <option value="Hampir Habis" {{ strtolower(request('status')) == 'hampir habis' ? 'selected' : '' }}>Hampir Habis (≤ 3 Btl)</option>
                            <option value="Kritis" {{ strtolower(request('status')) == 'kritis' ? 'selected' : '' }}>Kritis (≤ 2 Btl)</option>
                        </select>
                        <span class="material-symbols-outlined absolute right-2.5 top-1/2 -translate-y-1/2 pointer-events-none text-body-md text-text-muted">unfold_more</span>
                    </div>
                </div>

                <!-- Export / Batch Tools -->
                <div class="flex items-center gap-space-xs shrink-0 self-end xl:self-auto">
                    <button 
                        id="exportCsvBtn"
                        class="inline-flex items-center gap-space-xs px-3 h-10 rounded-lg bg-canvas-subtle hover:bg-canvas-bg text-text-secondary transition-colors font-label-md text-label-md cursor-pointer border border-border-subtle/50" 
                        type="button"
                    >
                        <span class="material-symbols-outlined text-body-md text-secondary">file_download</span>
                        Excel / CSV
                    </button>
                    <a
                        href="{{ route('laporan.pdf.stok') }}"
                        target="_blank"
                        class="inline-flex items-center gap-space-xs px-3 h-10 rounded-lg bg-canvas-subtle hover:bg-canvas-bg text-text-secondary transition-colors font-label-md text-label-md cursor-pointer border border-border-subtle/50" 
                    >
                        <span class="material-symbols-outlined text-body-md text-text-muted">print</span>
                        Cetak PDF
                    </a>
                    <a 
                        href="/barang"
                        class="w-10 h-10 rounded-lg bg-canvas-subtle hover:bg-canvas-bg text-text-secondary flex items-center justify-center transition-colors border border-border-subtle/50" 
                        title="Muat Ulang Data"
                    >
                        <span class="material-symbols-outlined text-body-lg">refresh</span>
                    </a>
                </div>
            </div>
        </div>

        <!-- Data Table Panel -->
        <div class="bg-card-surface rounded-xl shadow-sm overflow-hidden flex flex-col border border-border-subtle/50">
            <div class="overflow-x-auto w-full">
                <table class="w-full text-left border-collapse min-w-[1100px]" id="beverageTable">
                    <thead>
                        <tr class="bg-canvas-subtle text-text-muted font-label-sm text-label-sm uppercase tracking-wider border-b border-border-subtle/60">
                            <th class="py-3 px-space-md font-semibold">Minuman & Identitas</th>
                            <th class="py-3 px-3 font-semibold">Kategori</th>
                            <th class="py-3 px-3 font-semibold">Lokasi Terkini</th>
                            <th class="py-3 px-3 font-semibold text-center">Ukuran</th>
                            <th class="py-3 px-3 font-semibold text-right">Botol Utuh</th>
                            <th class="py-3 px-3 font-semibold text-right">Volume (ml)</th>
                            <th class="py-3 px-3 font-semibold text-right">Saldo Poin</th>
                            <th class="py-3 px-3 font-semibold text-right">HPP / Btl</th>
                            <th class="py-3 px-3 font-semibold text-right">Biaya / ml</th>
                            <th class="py-3 px-3 font-semibold text-center">Status</th>
                            <th class="py-3 px-space-md font-semibold text-center w-16">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="font-body-md text-body-md divide-y divide-border-subtle/40 text-text-primary" id="tableBody">
                        @forelse($barangs as $index => $item)
                            @php
                                $status = $item->status_label ?? 'Aman';
                                $rowBg = 'hover:bg-canvas-bg';
                                if ($status === 'Kritis') {
                                    $rowBg = 'bg-status-danger-bg/25 hover:bg-status-danger-bg/35';
                                } elseif ($status === 'Hampir Habis') {
                                    $rowBg = 'bg-status-warning-bg/20 hover:bg-status-warning-bg/30';
                                } elseif ($index % 2 == 1) {
                                    $rowBg = 'bg-surface-container-lowest hover:bg-canvas-bg';
                                }
                                
                                // Beverage icon based on category/name
                                $icon = 'liquor';
                                if (stripos($item->kategori, 'Liqueur') !== false) {
                                    $icon = 'local_bar';
                                } elseif (stripos($item->nama_barang, 'Wine') !== false) {
                                    $icon = 'wine_bar';
                                } elseif (stripos($item->kategori, 'Beer') !== false) {
                                    $icon = 'sports_bar';
                                }
                            @endphp
                            <tr 
                                class="{{ $rowBg }} transition-colors group beverage-row"
                                data-id="{{ $item->id }}"
                                data-name="{{ strtolower($item->nama_barang) }}"
                                data-sku="{{ strtolower($item->kode_barang) }}"
                                data-brand="{{ strtolower($item->brand ?? '') }}"
                                data-category="{{ $item->kategori }}"
                                data-location="{{ $item->lokasi ?: 'Belum ditentukan' }}"
                                data-status="{{ $status }}"
                            >
                                <!-- Minuman & Identitas -->
                                <td class="py-3 px-space-md">
                                    <div class="flex items-center gap-space-sm">
                                        <div class="w-10 h-10 rounded-lg {{ $status === 'Kritis' ? 'bg-status-danger-bg text-status-danger' : ($status === 'Hampir Habis' ? 'bg-status-warning-bg text-status-warning' : 'bg-surface-container text-secondary') }} flex items-center justify-center shrink-0">
                                            <span class="material-symbols-outlined text-headline-md">{{ $icon }}</span>
                                        </div>
                                        <div class="flex flex-col min-w-0">
                                            <span class="font-headline-md text-body-md text-text-primary font-semibold truncate group-hover:text-secondary transition-colors">
                                                {{ $item->nama_barang }}
                                            </span>
                                            <span class="font-tabular-data text-body-sm text-text-muted">
                                                SKU: {{ $item->kode_barang }} • {{ $item->brand ?: 'Brand belum dicatat' }}
                                            </span>
                                        </div>
                                    </div>
                                </td>

                                <!-- Kategori -->
                                <td class="py-3 px-3">
                                    <span class="inline-block px-2 py-0.5 rounded bg-canvas-subtle text-text-secondary font-label-sm text-label-sm">
                                        {{ $item->kategori }}
                                    </span>
                                </td>

                                <!-- Lokasi Terkini -->
                                <td class="py-3 px-3">
                                    <div class="flex items-center gap-1 text-text-secondary font-body-sm">
                                        <span class="material-symbols-outlined text-body-sm text-secondary">
                                            @if(stripos($item->lokasi, 'Speed') !== false)
                                                sports_bar
                                            @elseif(stripos($item->lokasi, 'Back Bar') !== false)
                                                table_restaurant
                                            @else
                                                inventory_2
                                            @endif
                                        </span>
                                        <span>{{ $item->lokasi ?: 'Belum ditentukan' }}</span>
                                    </div>
                                </td>

                                <!-- Ukuran -->
                                <td class="py-3 px-3 text-center">
                                    <span class="font-tabular-data text-tabular-data text-text-secondary">
                                        {{ $item->ukuran_ml ?? 700 }} ml
                                    </span>
                                </td>

                                <!-- Botol Utuh -->
                                <td class="py-3 px-3 text-right">
                                    <span class="font-tabular-data text-tabular-data font-semibold {{ $status === 'Kritis' ? 'text-status-danger font-bold' : ($status === 'Hampir Habis' ? 'text-status-warning font-bold' : 'text-text-primary') }}">
                                        {{ $item->stok }} btl
                                    </span>
                                </td>

                                <!-- Volume (ml) -->
                                <td class="py-3 px-3 text-right">
                                    <span class="font-tabular-data text-tabular-data {{ $status === 'Kritis' ? 'text-status-danger' : 'text-text-secondary' }}">
                                        {{ number_format($item->volume_ml ?? ($item->stok * 700), 0, ',', '.') }} ml
                                    </span>
                                </td>

                                <!-- Saldo Poin -->
                                <td class="py-3 px-3 text-right">
                                    <div class="inline-flex items-center justify-end gap-1">
                                        <span class="font-tabular-data text-tabular-data font-semibold {{ $status === 'Kritis' ? 'text-status-danger' : ($status === 'Hampir Habis' ? 'text-status-warning' : 'text-secondary') }}">
                                            {{ $item->saldo_poin }}
                                        </span>
                                        <span class="font-label-sm text-label-sm text-text-muted">pts</span>
                                    </div>
                                </td>

                                <!-- HPP / Btl -->
                                <td class="py-3 px-3 text-right font-tabular-data text-tabular-data">
                                    {{ $item->hpp !== null ? 'Rp ' . number_format((float) $item->hpp, 0, ',', '.') : 'Belum dicatat' }}
                                </td>

                                <!-- Biaya / ml -->
                                <td class="py-3 px-3 text-right font-tabular-data text-body-sm text-text-secondary">
                                    {{ $item->hpp !== null ? 'Rp ' . number_format($item->biaya_per_ml, 1, ',', '.') . '/ml' : 'Belum dicatat' }}
                                </td>

                                <!-- Status -->
                                <td class="py-3 px-3 text-center">
                                    @if($status === 'Kritis')
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-status-danger-bg text-status-danger font-label-sm text-label-sm font-medium">
                                            <span class="w-1.5 h-1.5 rounded-full bg-status-danger"></span> Kritis
                                        </span>
                                    @elseif($status === 'Hampir Habis')
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-status-warning-bg text-status-warning font-label-sm text-label-sm font-medium">
                                            <span class="w-1.5 h-1.5 rounded-full bg-status-warning"></span> Hampir Habis
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-status-safe-bg text-secondary font-label-sm text-label-sm font-medium">
                                            <span class="w-1.5 h-1.5 rounded-full bg-status-safe"></span> Aman
                                        </span>
                                    @endif
                                </td>

                                <!-- Aksi -->
                                <td class="py-3 px-space-md text-center">
                                    <div class="relative inline-block text-left">
                                        <button 
                                            class="p-1 rounded hover:bg-canvas-subtle text-text-secondary hover:text-text-primary transition-colors action-menu-trigger cursor-pointer" 
                                            type="button"
                                            data-id="{{ $item->id }}"
                                            data-name="{{ $item->nama_barang }}"
                                            data-stok="{{ $item->stok }}"
                                        >
                                            <span class="material-symbols-outlined text-headline-md">more_vert</span>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr id="noDataRow">
                                <td colspan="11" class="py-8 text-center text-text-muted">
                                    <span class="material-symbols-outlined text-space-xl mb-2 text-text-muted">search_off</span>
                                    <p class="font-body-md">Tidak ada data minuman yang sesuai dengan pencarian atau filter.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($barangs->hasPages())
                <div class="mt-4 border-t border-border-subtle p-space-md">
                    {{ $barangs->links() }}
                </div>
            @endif

            <!-- Summary Footbar & Aggregates -->
            <div class="bg-canvas-subtle p-space-md flex flex-col md:flex-row md:items-center justify-between gap-space-md border-t border-border-subtle/50">
                <div class="flex flex-wrap items-center gap-x-space-lg gap-y-1 font-body-sm text-body-sm text-text-secondary">
                    <div class="flex items-center gap-1.5">
                        <span class="w-2.5 h-2.5 rounded-full bg-secondary"></span>
                        <span>Grand Total: <strong class="text-text-primary font-tabular-data">{{ $totalBotol }} botol</strong></span>
                    </div>
                    <div>
                        <span>Volume: <strong class="text-text-primary font-tabular-data">{{ number_format($totalVolume, 0, ',', '.') }} ml</strong></span>
                    </div>
                    <div>
                        <span>Poin Konversi: <strong class="text-text-primary font-tabular-data">{{ number_format($totalPoin, 0, ',', '.') }} pts</strong></span>
                    </div>
                    <div class="pl-2 border-l border-text-muted/20">
                        <span>Nilai Aset: <strong class="text-secondary font-tabular-data font-semibold">Rp {{ number_format($totalNilai, 0, ',', '.') }}</strong></span>
                    </div>
                </div>

                <div class="flex items-center justify-end">
                    <span class="font-tabular-data text-body-sm text-text-muted">
                        Menampilkan {{ count($barangs) }} dari {{ $totalBarang }} barang
                    </span>
                </div>
            </div>
        </div>

        <!-- Operational Insights Bottom Row (Bento Layout) -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-gutter mt-margin">
            <!-- Formula Conversion Helper Card -->
            <div class="bg-callout-warm-bg rounded-xl p-space-md shadow-sm border border-callout-warm-border">
                <div class="flex items-start gap-space-sm">
                    <div class="w-9 h-9 rounded-lg bg-surface-container-highest text-on-tertiary-container flex items-center justify-center shrink-0">
                        <span class="material-symbols-outlined text-body-lg">balance</span>
                    </div>
                    <div>
                        <span class="font-label-sm text-label-sm uppercase tracking-wider text-on-tertiary-fixed-variant">Logika Poin Takaran Bar</span>
                        <h2 class="font-headline-md text-headline-md text-text-primary mt-0.5">Rumus Saldo & Poin Konversi</h2>
                    </div>
                </div>
                <p class="font-body-sm text-body-sm text-text-secondary mt-space-sm">
                    Untuk menjamin presisi inventory koktail craft, setiap <strong class="text-text-primary">1 Poin setara dengan {{ $mlPerPoint }} ml</strong> sesuai pengaturan gudang.
                </p>
                <div class="grid grid-cols-3 gap-space-xs mt-space-md text-center">
                    <div class="bg-card-surface/70 rounded-lg p-space-xs border border-callout-warm-border/50">
                        <span class="font-body-sm text-body-sm text-text-muted block">1 Shot (35ml)</span>
                        <span class="font-label-md text-label-md text-text-primary">0.5 Poin</span>
                    </div>
                    <div class="bg-card-surface/70 rounded-lg p-space-xs border border-callout-warm-border/50">
                        <span class="font-body-sm text-body-sm text-text-muted block">1 Porsi (70ml)</span>
                        <span class="font-label-md text-label-md text-secondary">1.0 Poin</span>
                    </div>
                    <div class="bg-card-surface/70 rounded-lg p-space-xs border border-callout-warm-border/50">
                        <span class="font-body-sm text-body-sm text-text-muted block">1 Botol (700ml)</span>
                        <span class="font-label-md text-label-md text-text-primary">{{ number_format($points700, 1, ',', '.') }} Poin</span>
                    </div>
                </div>
            </div>

            <!-- Storage Distribution Bar Chart Visual -->
            <div class="bg-card-surface rounded-xl p-space-md shadow-sm border border-border-subtle/50">
                <div class="flex items-center justify-between mb-space-xs">
                    <span class="font-headline-md text-headline-md text-text-primary">Alokasi Stok per Lokasi</span>
                    <span class="material-symbols-outlined text-text-muted">pie_chart</span>
                </div>
                <div class="space-y-space-sm mt-space-md">
                    @forelse($stokPerLokasi as $lokasi)
                        @php $persentaseLokasi = $totalBotol > 0 ? round($lokasi['jumlah'] / $totalBotol * 100) : 0; @endphp
                        <div>
                            <div class="flex justify-between font-body-sm text-body-sm mb-1 gap-2">
                                <span class="text-text-secondary truncate">{{ $lokasi['lokasi'] }}</span>
                                <span class="font-tabular-data font-semibold text-text-primary whitespace-nowrap">{{ $lokasi['jumlah'] }} btl ({{ $persentaseLokasi }}%)</span>
                            </div>
                            <div class="w-full bg-canvas-bg h-2 rounded-full overflow-hidden">
                                <div class="bg-secondary h-full rounded-full transition-all duration-500" style="width: {{ $persentaseLokasi }}%"></div>
                            </div>
                        </div>
                    @empty
                        <p class="font-body-sm text-body-sm text-text-muted">Belum ada data stok.</p>
                    @endforelse
                </div>
            </div>

            <!-- Alert / Fast Action Card -->
            <div class="bg-card-surface rounded-xl p-space-md shadow-sm flex flex-col justify-between border border-border-subtle/50">
                <div>
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-space-xs">
                            <span class="material-symbols-outlined text-status-danger text-headline-md">crisis_alert</span>
                            <span class="font-headline-md text-headline-md text-text-primary">Perhatian Restock</span>
                        </div>
                        <span class="px-2 py-0.5 rounded-full {{ $barangPerluRestock->isNotEmpty() ? 'bg-status-danger-bg text-status-danger' : 'bg-status-safe-bg text-secondary' }} font-label-sm text-label-sm font-medium">
                            {{ $barangPerluRestock->isNotEmpty() ? 'Perlu Ditinjau' : 'Stok Aman' }}
                        </span>
                    </div>
                    @if($barangPerluRestock->isNotEmpty())
                        @php $restockPertama = $barangPerluRestock->first(); @endphp
                        <p class="font-body-sm text-body-sm text-text-secondary mt-space-sm">
                            <strong>{{ $restockPertama->nama_barang }}</strong> tersisa {{ $restockPertama->stok }} {{ $restockPertama->satuan }} (minimum {{ $restockPertama->stok_minimum }}).
                            {{ $barangPerluRestock->count() }} SKU memerlukan pemeriksaan stok.
                        </p>
                    @else
                        <p class="font-body-sm text-body-sm text-text-secondary mt-space-sm">Tidak ada barang yang berada di bawah stok minimum.</p>
                    @endif
                </div>
                <div class="pt-space-md flex items-center gap-space-xs">
                    <a href="/monitoring-stok" class="flex-1 py-2 rounded-lg bg-canvas-subtle hover:bg-canvas-bg font-label-md text-label-md text-text-primary transition-colors text-center border border-border-subtle/40">
                        Monitoring Stok
                    </a>
                    <a href="/monitoring-stok" class="flex-1 py-2 rounded-lg bg-status-danger text-on-primary font-label-md text-label-md hover:bg-error transition-colors text-center shadow-sm">
                        Buat Rencana PO
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('drawers')
<!-- Row Context Dropdown Menu Mockup (Fixed Floating Overlay) -->
<div class="hidden fixed z-50 w-48 bg-card-surface rounded-lg shadow-xl py-1 text-text-primary font-body-sm text-body-sm transition-all border border-border-subtle/60" id="rowActionMenu">
    @can('manage-master-data')
        <a id="contextEditLink" class="flex items-center gap-2 px-3 py-2 hover:bg-canvas-bg text-text-primary transition-colors" href="#">
            <span class="material-symbols-outlined text-body-lg text-secondary">edit_note</span> Edit Minuman
        </a>
    @endcan
    <a class="flex items-center gap-2 px-3 py-2 hover:bg-canvas-bg text-text-primary transition-colors" href="/transaksi">
        <span class="material-symbols-outlined text-body-lg text-text-secondary">receipt_long</span> Kartu Riwayat Stok
    </a>
    <div class="h-px bg-border-subtle my-1"></div>
    @can('delete-master')
        <form id="contextDeleteForm" method="POST" action="#" onsubmit="return confirm('Apakah Anda yakin ingin menghapus SKU minuman ini?')">
            @csrf
            @method('DELETE')
            <button type="submit" class="w-full text-left flex items-center gap-2 px-3 py-2 hover:bg-status-danger-bg text-status-danger transition-colors cursor-pointer">
                <span class="material-symbols-outlined text-body-lg">delete_sweep</span> Hapus SKU
            </button>
        </form>
    @endcan
</div>

<!-- Slide-Over Drawer: Tambah / Edit Minuman -->
<div class="fixed inset-0 bg-sidebar-base/50 backdrop-blur-sm z-50 opacity-0 pointer-events-none transition-opacity duration-300" id="drawerBackdrop"></div>
<aside aria-label="Panel Tambah Minuman" class="fixed top-0 right-0 h-full w-full max-w-[460px] bg-card-surface z-50 shadow-2xl flex flex-col transform translate-x-full transition-transform duration-300 ease-in-out" id="productDrawer">
    <!-- Drawer Header -->
    <div class="h-16 px-space-lg bg-sidebar-surface text-on-primary flex items-center justify-between shrink-0">
        <div class="flex items-center gap-space-sm">
            <span class="material-symbols-outlined text-headline-lg text-primary-fixed">liquor</span>
            <div>
                <h2 class="font-headline-md text-headline-md font-semibold text-on-primary">Tambah Minuman Baru</h2>
                <span class="font-body-sm text-body-sm text-primary-fixed-dim">Registrasi inventaris & kalkulasi rasio</span>
            </div>
        </div>
        <button class="w-8 h-8 rounded-lg flex items-center justify-center text-on-primary/80 hover:text-on-primary hover:bg-sidebar-active transition-colors cursor-pointer" id="closeDrawerBtn" type="button">
            <span class="material-symbols-outlined text-body-lg">close</span>
        </button>
    </div>

    <!-- Drawer Scrollable Form -->
    <form id="addBeverageForm" action="/barang" method="POST" class="flex-1 flex flex-col min-h-0">
        @csrf
        <div class="flex-1 overflow-y-auto p-space-lg space-y-space-md">
            <!-- Beverage Name -->
            <div>
                <label class="block font-label-md text-label-md text-text-primary mb-1">Nama Minuman & Varian <span class="text-status-danger">*</span></label>
                <input 
                    name="nama_barang"
                    required
                    class="w-full h-10 px-3 bg-canvas-bg rounded-lg font-body-sm text-body-sm text-text-primary placeholder:text-text-muted focus:outline-none focus:bg-canvas-subtle border border-border-subtle/50" 
                    placeholder="Contoh: Hendrick's Gin Scottish" 
                    type="text" 
                    value="{{ old('nama_barang') }}"
                />
            </div>

            <!-- Category & Brand -->
            <div class="grid grid-cols-2 gap-space-sm">
                <div>
                    <label class="block font-label-md text-label-md text-text-primary mb-1">Kategori <span class="text-status-danger">*</span></label>
                    <select name="kategori" class="w-full h-10 px-3 bg-canvas-bg rounded-lg font-body-sm text-body-sm text-text-primary focus:outline-none border border-border-subtle/50">
                        <option value="Spirits" {{ old('kategori', 'Spirits') === 'Spirits' ? 'selected' : '' }}>Spirits</option>
                        <option value="Liqueur">Liqueur</option>
                        <option value="Wine">Wine</option>
                        <option value="Beer">Beer</option>
                        <option value="Mixer">Mixer</option>
                        <option value="Syrup">Syrup</option>
                    </select>
                </div>
                <div>
                    <label class="block font-label-md text-label-md text-text-primary mb-1">Brand / Produsen</label>
                    <input 
                        name="keterangan"
                        class="w-full h-10 px-3 bg-canvas-bg rounded-lg font-body-sm text-body-sm text-text-primary placeholder:text-text-muted focus:outline-none focus:bg-canvas-subtle border border-border-subtle/50" 
                        placeholder="William Grant & Sons" 
                        type="text" 
                        value="{{ old('keterangan') }}"
                    />
                </div>
            </div>

            <!-- Bottle Size & Conversion Calculation Field -->
            <div class="grid grid-cols-2 gap-space-sm">
                <div>
                    <label class="block font-label-md text-label-md text-text-primary mb-1">Ukuran Botol</label>
                    <div class="relative">
                        <select 
                            name="ukuran_ml"
                            class="w-full h-10 px-3 pr-8 bg-canvas-bg rounded-lg font-body-sm text-body-sm text-text-primary focus:outline-none border border-border-subtle/50 cursor-pointer" 
                            id="bottleVolumeSelect"
                        >
                            <option {{ old('ukuran_ml', '700') == '700' ? 'selected' : '' }} value="700">700 ml</option>
                            <option {{ old('ukuran_ml') == '750' ? 'selected' : '' }} value="750">750 ml</option>
                            <option {{ old('ukuran_ml') == '1000' ? 'selected' : '' }} value="1000">1.000 ml</option>
                        </select>
                        <span class="material-symbols-outlined absolute right-2.5 top-1/2 -translate-y-1/2 pointer-events-none text-body-md text-text-muted">unfold_more</span>
                    </div>
                </div>
                <div>
                    <label class="block font-label-md text-label-md text-text-primary mb-1">Poin per Botol</label>
                    <div class="relative">
                        <input 
                            class="w-full h-10 px-3 bg-canvas-subtle font-tabular-data text-body-sm font-semibold text-secondary rounded-lg cursor-not-allowed border border-border-subtle/50" 
                            id="calculatedPointsInput" 
                            readonly 
                            type="text" 
                            value="{{ number_format($points700, 1, ',', '.') }} Poin"
                        />
                        <span class="material-symbols-outlined absolute right-2.5 top-1/2 -translate-y-1/2 text-body-sm text-secondary">lock</span>
                    </div>
                </div>
            </div>

            <!-- Cost & Milliliter Cost -->
            <div class="grid grid-cols-2 gap-space-sm">
                <div>
                    <label class="block font-label-md text-label-md text-text-primary mb-1">Harga Beli / HPP (Rp)</label>
                    <div class="relative">
                        <span class="absolute left-3 top-1/2 -translate-y-1/2 font-label-sm text-text-muted">Rp</span>
                        <input 
                            id="hppInput"
                            name="hpp"
                            class="w-full h-10 pl-9 pr-3 bg-canvas-bg rounded-lg font-tabular-data text-body-sm text-text-primary focus:outline-none focus:bg-canvas-subtle border border-border-subtle/50" 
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
                        id="costPerMlInput"
                        class="w-full h-10 px-3 bg-canvas-subtle font-tabular-data text-body-sm text-text-muted rounded-lg cursor-not-allowed border border-border-subtle/50" 
                        readonly 
                        type="text" 
                        value=""
                    />
                </div>
            </div>

            <!-- Supplier Information -->
            <div>
                <label class="block font-label-md text-label-md text-text-primary mb-1">Pemasok Resmi (Supplier)</label>
                <input
                    name="supplier"
                    value="{{ old('supplier') }}"
                    class="w-full h-10 px-3 bg-canvas-bg rounded-lg font-body-sm text-body-sm text-text-primary focus:outline-none border border-border-subtle/50"
                    placeholder="Nama pemasok"
                    type="text"
                />
            </div>

            <!-- Initial Storage & Par Level -->
            <div class="grid grid-cols-2 gap-space-sm">
                <div>
                    <label class="block font-label-md text-label-md text-text-primary mb-1">Lokasi Rak Awal</label>
                    <select name="lokasi" class="w-full h-10 px-3 bg-canvas-bg rounded-lg font-body-sm text-body-sm text-text-primary focus:outline-none border border-border-subtle/50 cursor-pointer">
                        @foreach ($locations as $location)
                            <option value="{{ $location }}" @selected(old('lokasi', $locations[0] ?? null) === $location)>
                                {{ $location }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-label-md text-label-md text-text-primary mb-1">Par Level Minimum</label>
                    <div class="relative">
                        <input 
                            name="stok_minimum"
                            class="w-full h-10 px-3 pr-10 bg-canvas-bg rounded-lg font-tabular-data text-body-sm text-text-primary focus:outline-none border border-border-subtle/50" 
                            min="1" 
                            type="number" 
                            value="{{ old('stok_minimum', (int) ($warehouseSetting->default_stock_minimum ?: 3)) }}"
                        />
                        <span class="absolute right-3 top-1/2 -translate-y-1/2 font-label-sm text-label-sm text-text-muted">btl</span>
                    </div>
                </div>
            </div>

            <!-- Conversion Live Note -->
            <div class="p-3 rounded-lg bg-canvas-subtle flex items-start gap-2 border border-border-subtle/50">
                <span class="material-symbols-outlined text-body-md text-secondary shrink-0 mt-0.5">info</span>
                <span class="font-body-sm text-body-sm text-text-secondary leading-snug">
                    Penambahan botol baru akan otomatis meregistrasikan <strong>700 ml</strong> dan <strong>{{ number_format($points700, 1, ',', '.') }} Poin</strong> ke ledger inventaris setelah disetujui.
                </span>
            </div>
        </div>

        <!-- Drawer Footer Actions -->
        <div class="p-space-lg bg-card-surface shadow-lg flex items-center justify-end gap-space-sm shrink-0 border-t border-border-subtle/50">
            <button 
                class="px-4 py-2 rounded-lg bg-canvas-subtle hover:bg-canvas-bg font-label-md text-label-md text-text-secondary transition-colors cursor-pointer border border-border-subtle/40" 
                id="cancelDrawerBtn" 
                type="button"
            >
                Batalkan
            </button>
            <button 
                class="inline-flex items-center gap-space-xs px-space-lg py-2 rounded-lg bg-sidebar-surface text-on-primary hover:bg-sidebar-base transition-colors font-label-md text-label-md font-semibold cursor-pointer shadow-sm" 
                id="saveProductBtn" 
                type="submit"
            >
                <span class="material-symbols-outlined text-body-md">check</span>
                Simpan Minuman
            </button>
        </div>
    </form>
</aside>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Elements
        const openBtn = document.getElementById('openAddDrawerBtn');
        const closeBtn = document.getElementById('closeDrawerBtn');
        const cancelBtn = document.getElementById('cancelDrawerBtn');
        const drawer = document.getElementById('productDrawer');
        const backdrop = document.getElementById('drawerBackdrop');
        const saveBtn = document.getElementById('saveProductBtn');
        const volumeSelect = document.getElementById('bottleVolumeSelect');
        const pointsInput = document.getElementById('calculatedPointsInput');
        const hppInput = document.getElementById('hppInput');
        const costPerMlInput = document.getElementById('costPerMlInput');
        const actionTriggers = document.querySelectorAll('.action-menu-trigger');
        const contextMenu = document.getElementById('rowActionMenu');
        const contextEditLink = document.getElementById('contextEditLink');
        const contextDeleteForm = document.getElementById('contextDeleteForm');

        // Client-side search and filtering
        const tableSearch = document.getElementById('tableSearchInput');
        const categoryFilter = document.getElementById('categoryFilterSelect');
        const locationFilter = document.getElementById('locationFilterSelect');
        const statusFilter = document.getElementById('statusFilterSelect');
        const rows = document.querySelectorAll('.beverage-row');
        const noDataRow = document.getElementById('noDataRow');

        function applyFilters() {
            const query = (tableSearch ? tableSearch.value : '').toLowerCase().trim();
            const cat = (categoryFilter ? categoryFilter.value : '').trim();
            const loc = (locationFilter ? locationFilter.value : '').trim();
            const st = (statusFilter ? statusFilter.value : '').trim();

            let visibleCount = 0;

            rows.forEach(row => {
                const name = row.getAttribute('data-name') || '';
                const sku = row.getAttribute('data-sku') || '';
                const brand = row.getAttribute('data-brand') || '';
                const category = row.getAttribute('data-category') || '';
                const location = row.getAttribute('data-location') || '';
                const status = row.getAttribute('data-status') || '';

                const matchesQuery = !query || name.includes(query) || sku.includes(query) || brand.includes(query);
                const matchesCat = !cat || category === cat;
                const matchesLoc = !loc || location.includes(loc);
                const matchesStatus = !st || status.toLowerCase() === st.toLowerCase();

                if (matchesQuery && matchesCat && matchesLoc && matchesStatus) {
                    row.style.display = '';
                    visibleCount++;
                } else {
                    row.style.display = 'none';
                }
            });

            if (noDataRow) {
                noDataRow.style.display = visibleCount === 0 ? '' : 'none';
            }
        }

        if (tableSearch) tableSearch.addEventListener('input', applyFilters);
        if (categoryFilter) categoryFilter.addEventListener('change', applyFilters);
        if (locationFilter) locationFilter.addEventListener('change', applyFilters);
        if (statusFilter) statusFilter.addEventListener('change', applyFilters);

        // Synchronize top header search
        const globalSearch = document.getElementById('globalTopSearch');
        if (globalSearch && tableSearch) {
            globalSearch.addEventListener('input', function() {
                tableSearch.value = this.value;
                applyFilters();
            });
        }

        // Drawer Open / Close Functions
        function openDrawer() {
            backdrop.classList.remove('opacity-0', 'pointer-events-none');
            backdrop.classList.add('opacity-100');
            drawer.classList.remove('translate-x-full');
            drawer.classList.add('translate-x-0');
            if (contextMenu) contextMenu.classList.add('hidden');
        }

        function closeDrawer() {
            backdrop.classList.remove('opacity-100');
            backdrop.classList.add('opacity-0', 'pointer-events-none');
            drawer.classList.remove('translate-x-0');
            drawer.classList.add('translate-x-full');
        }

        if (openBtn) openBtn.addEventListener('click', openDrawer);
        if (closeBtn) closeBtn.addEventListener('click', closeDrawer);
        if (cancelBtn) cancelBtn.addEventListener('click', closeDrawer);
        if (backdrop) backdrop.addEventListener('click', closeDrawer);

        // Volume to Points Realtime Converter
        function updateCalculations() {
            const vol = parseInt(volumeSelect ? volumeSelect.value : 700, 10);
            const mlPerPoint = {{ $mlPerPoint }};
            const pointRules = @json($pointRules->pluck('points', 'volume_ml'));
            if (pointsInput) {
                const rulePoints = pointRules[String(vol)];
                pointsInput.value = (rulePoints !== undefined ? Number(rulePoints) : vol / mlPerPoint).toFixed(1) + ' Poin';
            }

            if (hppInput && costPerMlInput) {
                const rawHpp = parseFloat(hppInput.value) || 0;
                if (vol > 0 && rawHpp > 0) {
                    const perMl = (rawHpp / vol).toFixed(1);
                    costPerMlInput.value = 'Rp ' + Number(perMl).toLocaleString('id-ID') + ' / ml';
                } else {
                    costPerMlInput.value = '';
                }
            }
        }

        if (volumeSelect) volumeSelect.addEventListener('change', updateCalculations);
        if (hppInput) hppInput.addEventListener('input', updateCalculations);
        updateCalculations();

        // Context Action Popover toggle
        actionTriggers.forEach((trigger) => {
            trigger.addEventListener('click', function(e) {
                e.stopPropagation();
                const rect = trigger.getBoundingClientRect();
                const id = trigger.getAttribute('data-id');

                if (contextEditLink) {
                    contextEditLink.href = '/barang/' + id + '/edit';
                }
                if (contextDeleteForm) {
                    contextDeleteForm.action = '/barang/' + id;
                }

                contextMenu.style.top = (rect.bottom + window.scrollY + 4) + 'px';
                contextMenu.style.left = Math.max(10, (rect.left + window.scrollX - 160)) + 'px';
                contextMenu.classList.toggle('hidden');
            });
        });

        // Close popover when clicking anywhere else
        document.addEventListener('click', function() {
            if (contextMenu && !contextMenu.classList.contains('hidden')) {
                contextMenu.classList.add('hidden');
            }
        });

        // CSV Export Helper
        const exportCsvBtn = document.getElementById('exportCsvBtn');
        if (exportCsvBtn) {
            exportCsvBtn.addEventListener('click', function() {
                const table = document.getElementById('beverageTable');
                if (!table) return;
                let csv = [];
                const rows = table.querySelectorAll('tr');
                rows.forEach(row => {
                    if (row.style.display !== 'none') {
                        const cols = row.querySelectorAll('th, td');
                        let rowData = [];
                        cols.forEach((col, idx) => {
                            if (idx < cols.length - 1) { // exclude Action column
                                let text = col.innerText.replace(/(\r\n|\n|\r)/gm, ' ').replace(/"/g, '""').trim();
                                rowData.push('"' + text + '"');
                            }
                        });
                        csv.push(rowData.join(','));
                    }
                });
                const blob = new Blob([csv.join('\n')], { type: 'text/csv;charset=utf-8;' });
                const link = document.createElement('a');
                link.href = URL.createObjectURL(blob);
                link.setAttribute('download', 'Stok_Minuman_Cellar_' + new Date().toISOString().slice(0, 10) + '.csv');
                document.body.appendChild(link);
                link.click();
                document.body.removeChild(link);
            });
        }
    });
</script>
@endpush