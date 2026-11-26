@extends('layouts.app')

@section('title', 'Riwayat Transaksi | Smart WMS Minuman & Bar ERP')

@section('content')
<div class="w-full px-margin py-margin">
    <div class="flex flex-col w-full">
        <!-- Header -->
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-space-md mb-margin">
            <div>
                <div class="flex items-center gap-space-xs">
                    <span class="px-space-xs py-0.5 rounded bg-primary-fixed text-on-primary-fixed font-label-sm text-label-sm uppercase tracking-wide">MUTASI LOG</span>
                    <span class="font-body-sm text-body-sm text-text-muted">Aktivitas Keluar Masuk Minuman</span>
                </div>
                <h1 class="font-headline-xl text-headline-xl text-text-primary mt-1 tracking-tight">Riwayat Transaksi Stok</h1>
                <p class="font-body-md text-body-md text-text-secondary mt-0.5">Catatan lengkap pergerakan inventaris penerimaan supplier dan pengeluaran station bar.</p>
            </div>
            <div class="flex items-center gap-space-sm">
                <a href="/transaksi/masuk" class="inline-flex items-center gap-space-xs px-4 py-2 rounded-lg bg-status-safe-bg text-secondary font-label-md text-label-md hover:bg-emerald-100 transition-colors border border-status-safe/30">
                    <span class="material-symbols-outlined text-body-lg">input</span>
                    + Barang Masuk
                </a>
                <a href="/transaksi/keluar" class="inline-flex items-center gap-space-xs px-4 py-2 rounded-lg bg-sidebar-surface text-on-primary font-label-md text-label-md hover:bg-sidebar-base transition-colors shadow-sm">
                    <span class="material-symbols-outlined text-body-lg">output</span>
                    - Barang Keluar
                </a>
            </div>
        </div>

        <!-- Transaksi Table -->
        <div class="bg-card-surface rounded-xl shadow-sm border border-border-subtle/50 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse min-w-[900px]">
                    <thead>
                        <tr class="bg-canvas-subtle text-text-muted font-label-sm text-label-sm uppercase tracking-wider border-b border-border-subtle/50">
                            <th class="py-3 px-space-md font-semibold">Tanggal</th>
                            <th class="py-3 px-3 font-semibold">Minuman & SKU</th>
                            <th class="py-3 px-3 font-semibold text-center">Jenis</th>
                            <th class="py-3 px-3 font-semibold text-right">Jumlah</th>
                            <th class="py-3 px-3 font-semibold">Tujuan / Sumber</th>
                            <th class="py-3 px-3 font-semibold">Referensi</th>
                            <th class="py-3 px-space-md font-semibold">Keterangan</th>
                        </tr>
                    </thead>
                    <tbody class="font-body-md text-body-md divide-y divide-border-subtle/40 text-text-primary">
                        @forelse($transaksis as $t)
                            <tr class="hover:bg-canvas-bg transition-colors">
                                <td class="py-3 px-space-md font-tabular-data text-text-secondary whitespace-nowrap">
                                    {{ \Carbon\Carbon::parse($t->tanggal)->format('d M Y') }}
                                </td>
                                <td class="py-3 px-3">
                                    <div class="flex flex-col">
                                        <span class="font-semibold text-text-primary">{{ $t->barang->nama_barang ?? 'Minuman' }}</span>
                                        <span class="font-tabular-data text-body-sm text-text-muted">SKU: {{ $t->barang->kode_barang ?? '-' }}</span>
                                    </div>
                                </td>
                                <td class="py-3 px-3 text-center">
                                    @if($t->jenis === 'masuk')
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-status-safe-bg text-secondary font-label-sm text-label-sm font-medium">
                                            <span class="material-symbols-outlined text-body-sm">arrow_downward</span> Masuk
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-status-warning-bg text-status-warning font-label-sm text-label-sm font-medium">
                                            <span class="material-symbols-outlined text-body-sm">arrow_upward</span> Keluar
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3 px-3 text-right font-tabular-data font-bold {{ $t->jenis === 'masuk' ? 'text-secondary' : 'text-status-warning' }}">
                                    {{ $t->jenis === 'masuk' ? '+' : '-' }}{{ $t->jumlah }} btl
                                </td>
                                <td class="py-3 px-3 text-text-secondary">
                                    {{ $t->supplier?->name ?? $t->divisi ?? 'Counter Bar A' }}
                                </td>
                                <td class="py-3 px-3 font-tabular-data text-text-muted">
                                    {{ $t->referensi ?? '-' }}
                                </td>
                                <td class="py-3 px-space-md text-text-secondary">
                                    {{ $t->keterangan ?? '-' }}
                                </td>
                            </tr>
                        @empty
                            <!-- Sample Dummy Rows if empty -->
                            <tr class="hover:bg-canvas-bg transition-colors">
                                <td class="py-3 px-space-md font-tabular-data text-text-secondary">29 Apr 2025</td>
                                <td class="py-3 px-3">
                                    <span class="font-semibold text-text-primary">Absolut Vodka 700ml</span>
                                    <span class="block font-tabular-data text-body-sm text-text-muted">SKU: VDK-ABS-01</span>
                                </td>
                                <td class="py-3 px-3 text-center">
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-status-safe-bg text-secondary font-label-sm text-label-sm font-medium">
                                        <span class="material-symbols-outlined text-body-sm">arrow_downward</span> Masuk
                                    </span>
                                </td>
                                <td class="py-3 px-3 text-right font-tabular-data font-bold text-secondary">+12 btl</td>
                                <td class="py-3 px-3 text-text-secondary">PT. Multi Aneka Distribusi</td>
                                <td class="py-3 px-3 font-tabular-data text-text-muted">PO-2025-0428</td>
                                <td class="py-3 px-space-md text-text-secondary">Penerimaan batch bulanan</td>
                            </tr>
                            <tr class="hover:bg-canvas-bg transition-colors">
                                <td class="py-3 px-space-md font-tabular-data text-text-secondary">29 Apr 2025</td>
                                <td class="py-3 px-3">
                                    <span class="font-semibold text-text-primary">Bombay Sapphire Gin 700ml</span>
                                    <span class="block font-tabular-data text-body-sm text-text-muted">SKU: GIN-BMB-02</span>
                                </td>
                                <td class="py-3 px-3 text-center">
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-status-warning-bg text-status-warning font-label-sm text-label-sm font-medium">
                                        <span class="material-symbols-outlined text-body-sm">arrow_upward</span> Keluar
                                    </span>
                                </td>
                                <td class="py-3 px-3 text-right font-tabular-data font-bold text-status-warning">-2 btl</td>
                                <td class="py-3 px-3 text-text-secondary">Bar Speed Rail (Counter A)</td>
                                <td class="py-3 px-3 font-tabular-data text-text-muted">REQ-0429-01</td>
                                <td class="py-3 px-space-md text-text-secondary">Restock shift malam</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
