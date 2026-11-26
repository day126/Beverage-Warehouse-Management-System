@extends('layouts.app')

@section('title', 'Stock Opname | Smart WMS Minuman & Bar ERP')

@section('content')
<div class="w-full space-y-gutter px-margin py-margin">
    <div class="flex flex-col gap-gutter sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="font-label-sm text-label-sm uppercase tracking-wide text-secondary">Kontrol Persediaan</p>
            <h1 class="font-headline-xl text-headline-xl text-text-primary">Riwayat Stock Opname</h1>
            <p class="font-body-md text-body-md text-text-secondary">Setiap pencocokan menyimpan stok sistem, stok fisik, selisih, alasan, waktu, dan pemeriksa.</p>
        </div>
        <a href="{{ route('stock-opname.create') }}" class="inline-flex h-10 items-center justify-center gap-space-xs rounded-lg bg-sidebar-surface px-space-md font-label-md text-label-md text-on-primary hover:bg-sidebar-base">
            <span class="material-symbols-outlined">fact_check</span> Catat Pemeriksaan
        </a>
    </div>

    <div class="overflow-hidden rounded-xl border border-border-subtle bg-card-surface shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[850px] text-left">
                <thead class="bg-canvas-subtle font-label-sm text-label-sm uppercase text-text-muted">
                    <tr>
                        <th class="px-space-md py-3">Tanggal</th>
                        <th class="px-space-md py-3">Barang</th>
                        <th class="px-space-md py-3 text-right">Sistem</th>
                        <th class="px-space-md py-3 text-right">Fisik</th>
                        <th class="px-space-md py-3 text-right">Selisih</th>
                        <th class="px-space-md py-3">Alasan</th>
                        <th class="px-space-md py-3">Diperiksa oleh</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border-subtle font-body-md text-body-md">
                    @forelse($opnames as $opname)
                        <tr>
                            <td class="whitespace-nowrap px-space-md py-3">{{ $opname->checked_at->format('d/m/Y') }}</td>
                            <td class="px-space-md py-3">
                                <span class="font-label-md text-label-md text-text-primary">{{ $opname->barang->nama_barang }}</span>
                                <span class="block text-body-sm text-text-muted">{{ $opname->barang->kode_barang }}</span>
                            </td>
                            <td class="px-space-md py-3 text-right tabular-nums">{{ $opname->system_stock }}</td>
                            <td class="px-space-md py-3 text-right tabular-nums">{{ $opname->physical_stock }}</td>
                            <td class="px-space-md py-3 text-right font-semibold tabular-nums {{ $opname->difference < 0 ? 'text-status-danger' : ($opname->difference > 0 ? 'text-secondary' : 'text-text-muted') }}">
                                {{ $opname->difference > 0 ? '+' : '' }}{{ $opname->difference }}
                            </td>
                            <td class="max-w-sm px-space-md py-3">{{ $opname->reason }}</td>
                            <td class="px-space-md py-3">{{ $opname->user->name }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-space-md py-space-xl text-center text-text-muted">Belum ada pemeriksaan stok yang tercatat.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($opnames->hasPages())
            <div class="border-t border-border-subtle p-space-md">{{ $opnames->links() }}</div>
        @endif
    </div>
</div>
@endsection
