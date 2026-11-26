@extends('layouts.app')

@section('title', 'Laporan Stok Minuman | Smart WMS Minuman & Bar ERP')

@section('content')
<div class="w-full px-margin py-margin">
    <div class="flex flex-col w-full">
        <!-- Header -->
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-space-md mb-margin">
            <div>
                <div class="flex items-center gap-space-xs">
                    <span class="px-space-xs py-0.5 rounded bg-primary-fixed text-on-primary-fixed font-label-sm text-label-sm uppercase tracking-wide">LAPORAN CELLAR</span>
                    <span class="font-body-sm text-body-sm text-text-muted">Valuasi & Status Inventaris</span>
                </div>
                <h1 class="font-headline-xl text-headline-xl text-text-primary mt-1 tracking-tight">Laporan Posisi Stok Minuman</h1>
                <p class="font-body-md text-body-md text-text-secondary mt-0.5">Rekapitulasi kuantitas botol fisik, volume cairan total, dan nilai buku aset minuman.</p>
            </div>
            <div class="flex items-center gap-space-sm">
                <button onclick="window.print()" class="inline-flex items-center gap-space-xs px-4 py-2 rounded-lg bg-canvas-subtle hover:bg-canvas-bg text-text-secondary font-label-md text-label-md transition-colors border border-border-subtle/50 cursor-pointer">
                    <span class="material-symbols-outlined text-body-md">print</span>
                    Cetak Laporan
                </button>
            </div>
        </div>

        <!-- KPI Banner -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-gutter mb-margin">
            <div class="bg-card-surface rounded-xl p-space-md shadow-sm border border-border-subtle/50">
                <span class="font-label-sm text-label-sm text-text-muted uppercase tracking-wider">Total Item SKU</span>
                <div class="font-metric-stat text-metric-stat text-text-primary mt-1">{{ count($barangs) }} SKU</div>
                <span class="font-body-sm text-body-sm text-secondary">Tersedia di Gudang & Bar</span>
            </div>
            <div class="bg-card-surface rounded-xl p-space-md shadow-sm border border-border-subtle/50">
                <span class="font-label-sm text-label-sm text-text-muted uppercase tracking-wider">Total Botol Utuh</span>
                <div class="font-metric-stat text-metric-stat text-text-primary mt-1">{{ $totalBotol }} btl</div>
                <span class="font-body-sm text-body-sm text-status-safe">Stok Fisik Aktif</span>
            </div>
            <div class="bg-card-surface rounded-xl p-space-md shadow-sm border border-border-subtle/50">
                <span class="font-label-sm text-label-sm text-text-muted uppercase tracking-wider">Total Volume Cairan</span>
                <div class="font-metric-stat text-metric-stat text-text-primary mt-1">{{ number_format($totalVolume, 0, ',', '.') }} ml</div>
                <span class="font-body-sm text-body-sm text-secondary">Terkalkulasi Otomatis</span>
            </div>
            <div class="bg-card-surface rounded-xl p-space-md shadow-sm border border-border-subtle/50">
                <span class="font-label-sm text-label-sm text-text-muted uppercase tracking-wider">Total Nilai Buku</span>
                <div class="font-metric-stat text-metric-stat text-secondary mt-1">Rp {{ number_format($totalNilai / 1000000, 2, ',', '.') }}M</div>
                <span class="font-body-sm text-body-sm text-text-secondary">Valuasi HPP Aset</span>
            </div>
        </div>

        <!-- Table Card -->
        <div class="bg-card-surface rounded-xl shadow-sm border border-border-subtle/50 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse min-w-[1000px]">
                    <thead>
                        <tr class="bg-canvas-subtle text-text-muted font-label-sm text-label-sm uppercase tracking-wider border-b border-border-subtle/50">
                            <th class="py-3 px-space-md font-semibold">SKU & Minuman</th>
                            <th class="py-3 px-3 font-semibold">Kategori</th>
                            <th class="py-3 px-3 font-semibold">Lokasi Terkini</th>
                            <th class="py-3 px-3 font-semibold text-center">Ukuran</th>
                            <th class="py-3 px-3 font-semibold text-right">Stok Fisik</th>
                            <th class="py-3 px-3 font-semibold text-right">Total ml</th>
                            <th class="py-3 px-3 font-semibold text-right">Saldo Pts</th>
                            <th class="py-3 px-3 font-semibold text-right">HPP / Btl</th>
                            <th class="py-3 px-3 font-semibold text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody class="font-body-md text-body-md divide-y divide-border-subtle/40 text-text-primary">
                        @forelse($barangs as $item)
                            @php
                                $status = $item->status_label ?? 'Aman';
                            @endphp
                            <tr class="hover:bg-canvas-bg transition-colors">
                                <td class="py-3 px-space-md font-semibold">
                                    <div class="flex flex-col">
                                        <span>{{ $item->nama_barang }}</span>
                                        <span class="font-tabular-data text-body-sm text-text-muted">SKU: {{ $item->kode_barang }} • {{ $item->brand ?: 'Brand belum dicatat' }}</span>
                                    </div>
                                </td>
                                <td class="py-3 px-3">
                                    <span class="inline-block px-2 py-0.5 rounded bg-canvas-subtle text-text-secondary font-label-sm text-label-sm">{{ $item->kategori }}</span>
                                </td>
                                <td class="py-3 px-3 text-text-secondary">{{ $item->lokasi ?: 'Belum ditentukan' }}</td>
                                <td class="py-3 px-3 text-center font-tabular-data">{{ $item->ukuran_ml ?? 700 }} ml</td>
                                <td class="py-3 px-3 text-right font-tabular-data font-semibold">{{ $item->stok }} btl</td>
                                <td class="py-3 px-3 text-right font-tabular-data text-text-secondary">{{ number_format($item->volume_ml ?? ($item->stok * 700), 0, ',', '.') }} ml</td>
                                <td class="py-3 px-3 text-right font-tabular-data font-semibold text-secondary">{{ $item->saldo_poin ?? round(($item->stok * 700)/70) }} pts</td>
                                <td class="py-3 px-3 text-right font-tabular-data">{{ $item->hpp !== null ? 'Rp ' . number_format((float) $item->hpp, 0, ',', '.') : 'Belum dicatat' }}</td>
                                <td class="py-3 px-3 text-center">
                                    @if($status === 'Kritis')
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-status-danger-bg text-status-danger font-label-sm text-label-sm">Kritis</span>
                                    @elseif($status === 'Hampir Habis')
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-status-warning-bg text-status-warning font-label-sm text-label-sm">Hampir Habis</span>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-status-safe-bg text-secondary font-label-sm text-label-sm">Aman</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="py-8 text-center text-text-muted">Data stok tidak tersedia.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection