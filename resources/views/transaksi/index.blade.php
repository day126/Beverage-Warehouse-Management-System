@extends('layouts.app')

@section('title', 'Riwayat Transaksi | BevWMS')

@section('content')
<div class="w-full px-margin py-margin">
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-space-md mb-margin">
        <div>
            <div class="flex items-center gap-space-xs">
                <span class="px-space-xs py-0.5 rounded bg-primary-fixed text-on-primary-fixed font-label-sm text-label-sm uppercase tracking-wide">MUTASI LOG</span>
                <span class="font-body-sm text-body-sm text-text-muted">Barang Masuk & Keluar</span>
            </div>
            <h1 class="font-headline-xl text-headline-xl text-text-primary mt-1 tracking-tight">Riwayat Transaksi Stok</h1>
            <p class="font-body-md text-body-md text-text-secondary mt-0.5">Seluruh mutasi stok: barang baru / masuk dan barang keluar.</p>
        </div>
        <div class="flex gap-space-sm">
        @can('record-stock-in')
            <a href="{{ route('transaksi.masuk.create') }}" class="inline-flex items-center gap-space-xs px-4 py-2 rounded-lg bg-canvas-subtle text-text-primary border border-border-subtle/50 font-label-md text-label-md hover:bg-canvas-bg transition-colors">
                <span class="material-symbols-outlined text-body-lg">input</span>
                Barang Masuk
            </a>
        @endcan
        @can('record-stock-out')
            <a href="{{ route('transaksi.keluar.create') }}" class="inline-flex items-center gap-space-xs px-4 py-2 rounded-lg bg-sidebar-surface text-on-primary font-label-md text-label-md hover:bg-sidebar-base transition-colors shadow-sm">
                <span class="material-symbols-outlined text-body-lg">output</span>
                Barang Keluar
            </a>
        @endcan
        </div>
    </div>

    <div class="flex gap-space-xs mb-space-md">
        @foreach([null => 'Semua', 'masuk' => 'Masuk', 'keluar' => 'Keluar'] as $j => $label)
            <a href="{{ route('transaksi.index', $j ? ['jenis' => $j] : []) }}" class="px-4 py-1.5 rounded-lg border border-border-subtle/50 font-label-md text-label-md {{ request('jenis') == $j ? 'bg-sidebar-surface text-on-primary' : 'bg-canvas-subtle text-text-secondary' }}">{{ $label }}</a>
        @endforeach
    </div>

    <div class="bg-card-surface rounded-xl shadow-sm border border-border-subtle/50 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse min-w-[900px]">
                <thead>
                    <tr class="bg-canvas-subtle text-text-muted font-label-sm text-label-sm uppercase tracking-wider border-b border-border-subtle/50">
                        <th class="py-3 px-space-md font-semibold">Tanggal</th>
                        <th class="py-3 px-3 font-semibold">Minuman & SKU</th>
                        <th class="py-3 px-3 font-semibold">Jenis</th>
                        <th class="py-3 px-3 font-semibold text-right">Jumlah</th>
                        <th class="py-3 px-3 font-semibold">Dicatat Oleh</th>
                        <th class="py-3 px-3 font-semibold">Referensi</th>
                        <th class="py-3 px-space-md font-semibold">Keterangan</th>
                        <th class="py-3 px-space-md font-semibold">Status / Aksi</th>
                    </tr>
                </thead>
                <tbody class="font-body-md text-body-md divide-y divide-border-subtle/40 text-text-primary">
                    @forelse($transaksis as $t)
                        <tr class="hover:bg-canvas-bg transition-colors">
                            <td class="py-3 px-space-md font-tabular-data text-text-secondary whitespace-nowrap">{{ \Carbon\Carbon::parse($t->tanggal)->format('d M Y') }}</td>
                            <td class="py-3 px-3">
                                <span class="block font-semibold text-text-primary">{{ $t->barang->nama_barang ?? 'Minuman' }}</span>
                                <span class="block font-tabular-data text-body-sm text-text-muted">SKU: {{ $t->barang->kode_barang ?? '-' }}</span>
                            </td>
                            <td class="py-3 px-3"><span class="px-2 py-0.5 rounded font-label-sm text-label-sm {{ $t->jenis === 'masuk' ? 'bg-primary-fixed text-on-primary-fixed' : 'bg-status-danger-bg text-status-danger' }}">{{ $t->jenis === 'masuk' ? (($t->referensi === 'STOK-AWAL') ? 'Barang Baru' : 'Masuk') : 'Keluar' }}</span></td>
                            <td class="py-3 px-3 text-right font-tabular-data font-bold {{ $t->jenis === 'masuk' ? 'text-secondary' : 'text-status-warning' }}">{{ $t->jenis === 'masuk' ? '+' : '-' }}{{ $t->jumlah }} btl</td>
                            <td class="py-3 px-3 text-text-secondary">{{ $t->user->name ?? '-' }}</td>
                            <td class="py-3 px-3 font-tabular-data text-text-muted">{{ $t->nomor_requisition ?? $t->referensi ?? '-' }}</td>
                            <td class="py-3 px-space-md text-text-secondary">{{ $t->keterangan ?? '-' }}</td>
                            <td class="py-3 px-space-md">
                                @if($t->voids_transaksi_id)
                                    Pembatalan #{{ $t->voids_transaksi_id }}
                                @elseif($t->cancelled_at)
                                    Dibatalkan oleh {{ $t->cancelledBy->name ?? '-' }} pada {{ $t->cancelled_at->format('d/m/Y H:i') }}
                                @else
                                    @can('manage-master-data')
                                        <form method="POST" action="{{ route('transaksi.cancel', $t) }}" onsubmit="return confirm('Batalkan transaksi ini dan sesuaikan stok?')">
                                            @csrf
                                            <button type="submit" class="text-status-danger font-semibold cursor-pointer">Batalkan</button>
                                        </form>
                                    @else
                                        Aktif
                                    @endcan
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-8 text-center text-text-muted">Belum ada transaksi tercatat.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($transaksis->hasPages())
            <div class="border-t border-border-subtle p-space-md">
                {{ $transaksis->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
