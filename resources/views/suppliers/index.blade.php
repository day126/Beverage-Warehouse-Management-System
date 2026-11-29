@extends('layouts.app')

@section('title', 'Supplier | Smart WMS Minuman & Bar ERP')

@section('content')
<div class="w-full px-margin py-margin space-y-gutter">
    <div class="flex flex-col gap-gutter sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="font-label-sm text-label-sm uppercase tracking-wide text-secondary">Master Data</p>
            <h1 class="font-headline-xl text-headline-xl text-text-primary">Supplier</h1>
            <p class="font-body-md text-body-md text-text-secondary">Kelola pemasok untuk penerimaan barang dan purchase order.</p>
        </div>
        @can('manage-master-data')
            <a href="{{ route('suppliers.create') }}" class="inline-flex h-10 items-center justify-center gap-space-xs rounded-lg bg-sidebar-surface px-space-md font-label-md text-label-md text-on-primary hover:bg-sidebar-base">
                <span class="material-symbols-outlined">add</span> Tambah Supplier
            </a>
        @endcan
    </div>

    <div class="overflow-hidden rounded-xl border border-border-subtle bg-card-surface shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[760px] text-left">
                <thead class="bg-canvas-subtle font-label-sm text-label-sm uppercase text-text-muted">
                    <tr>
                        <th class="px-space-md py-3">Nama Supplier</th>
                        <th class="px-space-md py-3">Kontak</th>
                        <th class="px-space-md py-3">Pemakaian</th>
                        <th class="px-space-md py-3">Status</th>
                        <th class="px-space-md py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border-subtle font-body-md text-body-md">
                    @forelse($suppliers as $supplier)
                        <tr>
                            <td class="px-space-md py-3">
                                <span class="font-label-md text-label-md text-text-primary">{{ $supplier->name }}</span>
                                @if($supplier->address)
                                    <span class="block max-w-sm truncate text-text-muted">{{ $supplier->address }}</span>
                                @endif
                            </td>
                            <td class="px-space-md py-3 text-text-secondary">
                                {{ $supplier->contact_name ?: '—' }}<br>
                                {{ $supplier->phone ?: $supplier->email ?: '—' }}
                            </td>
                            <td class="px-space-md py-3 text-text-secondary">
                                {{ $supplier->barangs_count }} barang · {{ $supplier->purchase_orders_count }} PO · {{ $supplier->transaksi_stoks_count }} penerimaan
                            </td>
                            <td class="px-space-md py-3">
                                <span class="rounded-full px-2.5 py-1 font-label-sm text-label-sm {{ $supplier->is_active ? 'bg-status-safe-bg text-secondary' : 'bg-canvas-subtle text-text-muted' }}">
                                    {{ $supplier->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="px-space-md py-3 text-right">
                                <div class="inline-flex items-center gap-space-xs">
                                    @can('manage-master-data')
                                        <a href="{{ route('suppliers.edit', $supplier) }}" class="rounded-lg border border-border-subtle px-3 py-1.5 font-label-sm text-label-sm text-text-secondary hover:bg-canvas-subtle">Edit</a>
                                    @endcan
                                    @can('delete-master')
                                        <form action="{{ route('suppliers.destroy', $supplier) }}" method="POST" onsubmit="return confirm('Hapus supplier ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button class="rounded-lg border border-status-danger/30 px-3 py-1.5 font-label-sm text-label-sm text-status-danger hover:bg-status-danger-bg" type="submit">Hapus</button>
                                        </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-space-md py-space-xl text-center text-text-muted">
                                Belum ada supplier. Tambahkan supplier sebelum mencatat penerimaan barang.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($suppliers->hasPages())
            <div class="border-t border-border-subtle p-space-md">{{ $suppliers->links() }}</div>
        @endif
    </div>
</div>
@endsection
