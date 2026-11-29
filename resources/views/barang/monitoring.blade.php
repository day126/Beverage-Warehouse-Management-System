@extends('layouts.app')

@section('title', 'Monitoring & Purchase Order | Smart WMS Minuman & Bar ERP')

@section('content')
<div class="w-full px-margin py-margin">
    <div class="flex flex-col w-full">
        <!-- Header -->
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-space-md mb-margin">
            <div>
                <div class="flex items-center gap-space-xs">
                    <span class="px-space-xs py-0.5 rounded bg-status-warning-bg text-status-warning font-label-sm text-label-sm uppercase tracking-wide">RESTOCK WATCH</span>
                    <span class="font-body-sm text-body-sm text-text-muted">Ambang Batas Par Level</span>
                </div>
                <h1 class="font-headline-xl text-headline-xl text-text-primary mt-1 tracking-tight">Monitoring Stok & Purchase Order</h1>
                <p class="font-body-md text-body-md text-text-secondary mt-0.5">Daftar SKU minuman yang mendekati atau di bawah par level minimum untuk segera dilakukan reorder.</p>
            </div>
            <div class="flex items-center gap-space-sm">
                <a href="/barang" class="inline-flex items-center gap-space-xs px-4 py-2 rounded-lg bg-canvas-subtle hover:bg-canvas-bg text-text-secondary font-label-md text-label-md transition-colors border border-border-subtle/50">
                    <span class="material-symbols-outlined text-body-md">liquor</span>
                    Lihat Semua Stok
                </a>
            </div>
        </div>

        <!-- Perlu Order Table -->
        <div class="bg-card-surface rounded-xl shadow-sm border border-border-subtle/50 overflow-hidden mb-margin">
            <div class="p-space-md bg-canvas-subtle border-b border-border-subtle/50 flex items-center justify-between">
                <div class="flex items-center gap-space-xs">
                    <span class="material-symbols-outlined text-status-danger text-headline-md">crisis_alert</span>
                    <h2 class="font-headline-md text-headline-md text-text-primary">Minuman Perlu Restock Segera</h2>
                </div>
                <span class="font-label-sm text-label-sm text-text-muted">Di bawah ambang batas par minimum</span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse min-w-[900px]">
                    <thead>
                        <tr class="bg-canvas-subtle text-text-muted font-label-sm text-label-sm uppercase tracking-wider border-b border-border-subtle/50">
                            <th class="py-3 px-space-md">Minuman</th>
                            <th class="py-3 px-3">Kategori</th>
                            <th class="py-3 px-3">Lokasi</th>
                            <th class="py-3 px-3 text-right">Stok Saat Ini</th>
                            <th class="py-3 px-3 text-right">Par Level</th>
                            <th class="py-3 px-3 text-right">Saran Order</th>
                            <th class="py-3 px-3 text-center">Status</th>
                            <th class="py-3 px-space-md text-center">Tindakan</th>
                        </tr>
                    </thead>
                    <tbody class="font-body-md text-body-md divide-y divide-border-subtle/40 text-text-primary">
                        @php
                            $needOrders = $barangs->filter(function($b) {
                                return ($b->stok ?? 0) <= ($b->stok_minimum ?? 3);
                            });
                        @endphp

                        @forelse($needOrders as $item)
                            <tr class="hover:bg-canvas-bg transition-colors">
                                <td class="py-3 px-space-md font-semibold">
                                    <div class="flex items-center gap-space-sm">
                                        <div class="w-9 h-9 rounded-lg bg-status-danger-bg text-status-danger flex items-center justify-center shrink-0">
                                            <span class="material-symbols-outlined text-body-lg">liquor</span>
                                        </div>
                                        <div>
                                            <span>{{ $item->nama_barang }}</span>
                                            <span class="block font-tabular-data text-body-sm text-text-muted">SKU: {{ $item->kode_barang }}</span>
                                        </div>
                                    </div>
                                </td>
                                <td class="py-3 px-3">
                                    <span class="inline-block px-2 py-0.5 rounded bg-canvas-subtle text-text-secondary font-label-sm text-label-sm">{{ $item->kategori }}</span>
                                </td>
                                <td class="py-3 px-3 text-text-secondary">{{ $item->lokasi ?: 'Belum ditentukan' }}</td>
                                <td class="py-3 px-3 text-right font-tabular-data font-bold text-status-danger">{{ $item->stok }} btl</td>
                                <td class="py-3 px-3 text-right font-tabular-data text-text-secondary">{{ $item->stok_minimum }} btl</td>
                                <td class="py-3 px-3 text-right font-tabular-data font-bold text-secondary">
                                    +{{ max(1, $item->stok_minimum - $item->stok) }} btl
                                </td>
                                <td class="py-3 px-3 text-center">
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-status-danger-bg text-status-danger font-label-sm text-label-sm">
                                        <span class="w-1.5 h-1.5 rounded-full {{ $item->status_label === 'Kritis' ? 'bg-status-danger' : 'bg-status-warning' }}"></span> {{ $item->status_label }}
                                    </span>
                                </td>
                                <td class="py-3 px-space-md text-center">
                                    <form action="{{ route('purchase-orders.store') }}" method="POST">
                                        @csrf
                                        <input type="hidden" name="barang_id" value="{{ $item->id }}">
                                        <input type="hidden" name="jumlah_pesan" value="{{ max(1, $item->stok_minimum - $item->stok) }}">
                                        <input type="hidden" name="tanggal_pesan" value="{{ now()->toDateString() }}">
                                        <select name="supplier_id" aria-label="Supplier untuk {{ $item->nama_barang }}" class="mb-2 max-w-full rounded border border-border-subtle bg-card-surface px-2 py-1 text-body-sm">
                                            <option value="">Pilih supplier</option>
                                            @foreach($suppliers as $supplier)
                                                <option value="{{ $supplier->id }}" @selected($item->supplier_id === $supplier->id)>{{ $supplier->name }}</option>
                                            @endforeach
                                        </select>
                                        <button type="submit" class="px-3 py-1.5 rounded-lg bg-sidebar-surface text-on-primary hover:bg-sidebar-base font-label-sm text-label-sm transition-colors cursor-pointer">
                                            + Buat Rencana PO
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="py-8 text-center text-text-muted">
                                    <span class="material-symbols-outlined text-space-xl mb-2 text-status-safe">check_circle</span>
                                    <p class="font-body-md">Semua stok minuman saat ini aman dan berada di atas par level minimum.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($purchaseOrders->hasPages())
                <div class="border-t border-border-subtle p-space-md">
                    {{ $purchaseOrders->links() }}
                </div>
            @endif
        </div>

        <!-- Riwayat Purchase Orders Table -->
        <div class="bg-card-surface rounded-xl shadow-sm border border-border-subtle/50 overflow-hidden">
            <div class="p-space-md bg-canvas-subtle border-b border-border-subtle/50 flex items-center justify-between">
                <div class="flex items-center gap-space-xs">
                    <span class="material-symbols-outlined text-secondary text-headline-md">receipt_long</span>
                    <h2 class="font-headline-md text-headline-md text-text-primary">Riwayat Purchase Order (PO)</h2>
                </div>
                <a href="/purchase-orders/csv" class="font-label-sm text-label-sm text-secondary hover:underline flex items-center gap-1">
                    <span class="material-symbols-outlined text-body-sm">file_download</span> Ekspor PO
                </a>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse min-w-[800px]">
                    <thead>
                        <tr class="bg-canvas-subtle text-text-muted font-label-sm text-label-sm uppercase tracking-wider border-b border-border-subtle/50">
                            <th class="py-3 px-space-md">No. PO</th>
                            <th class="py-3 px-3">Tanggal Pesan</th>
                            <th class="py-3 px-3">Supplier</th>
                            <th class="py-3 px-3">Minuman Dipesan</th>
                            <th class="py-3 px-3 text-right">Jumlah</th>
                            <th class="py-3 px-3 text-center">Status</th>
                            <th class="py-3 px-3 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="font-body-md text-body-md divide-y divide-border-subtle/40 text-text-primary">
                        @forelse($purchaseOrders as $po)
                            <tr class="hover:bg-canvas-bg transition-colors">
                                <td class="py-3 px-space-md font-tabular-data font-semibold">{{ $po->nomor_po ?? ('PO-' . $po->id) }}</td>
                                <td class="py-3 px-3 font-tabular-data text-text-secondary">{{ $po->tanggal_pesan }}</td>
                                <td class="py-3 px-3 text-text-secondary">{{ $po->supplier ?: 'Belum ditentukan' }}</td>
                                <td class="py-3 px-3 font-medium">{{ $po->barang->nama_barang ?? '-' }}</td>
                                <td class="py-3 px-3 text-right font-tabular-data font-semibold text-text-primary">{{ $po->jumlah_pesan }} {{ $po->satuan }}</td>
                                <td class="py-3 px-3 text-center">
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-status-safe-bg text-secondary font-label-sm text-label-sm">
                                        {{ ucfirst($po->status) }}
                                    </span>
                                </td>
                                <td class="py-3 px-3 text-center">
                                    @can('approve-po')
                                        @if($po->status === 'draft')
                                            <form action="{{ route('purchase-orders.approve', $po->id) }}" method="POST" class="inline">
                                                @csrf
                                                <button type="submit" class="rounded-lg bg-emerald-800 px-3 py-1.5 text-sm font-semibold text-white">Approve</button>
                                            </form>
                                        @elseif($po->status === 'approved')
                                            <form action="{{ route('purchase-orders.receive', $po->id) }}" method="POST" class="inline">
                                                @csrf
                                                <button type="submit" class="rounded-lg border border-secondary px-3 py-1.5 text-sm font-semibold text-secondary">Terima Barang</button>
                                            </form>
                                        @else
                                            <span class="text-sm text-text-muted">Selesai</span>
                                        @endif
                                    @else
                                        <span class="text-sm text-text-muted">—</span>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-8 text-center text-text-muted">Belum ada purchase order.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection