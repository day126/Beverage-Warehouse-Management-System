@extends('layouts.app')

@section('title', 'Stok Minuman | BevWMS')

@section('content')
<div class="w-full px-margin py-margin">
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-space-md mb-margin">
        <div>
            <h1 class="font-headline-xl text-headline-xl text-text-primary tracking-tight">Stok Minuman</h1>
            <p class="font-body-md text-body-md text-text-secondary mt-0.5">Periksa daftar minuman dan sisa stok.</p>
        </div>
    </div>

    @if($jumlahMenipis > 0)
        <div class="mb-margin flex items-center gap-space-sm rounded-xl border border-status-danger/40 bg-status-danger-bg px-space-md py-space-sm text-status-danger">
            <span class="material-symbols-outlined">warning</span>
            <span class="font-label-md text-label-md">{{ $jumlahMenipis }} minuman stoknya menipis atau di bawah batas minimum.</span>
        </div>
    @endif


    <form method="GET" action="{{ route('barang.index') }}" class="bg-card-surface rounded-xl shadow-sm border border-border-subtle/50 p-space-md mb-margin grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-space-sm items-end">
        <input name="search" value="{{ request('search') }}" placeholder="Cari minuman, SKU, brand..." class="h-10 px-3 bg-canvas-bg rounded-lg font-body-sm text-body-sm focus:outline-none" type="text">
        <select name="kategori" class="h-10 px-3 bg-canvas-bg rounded-lg font-body-sm text-body-sm focus:outline-none">
            <option value="">Semua Kategori</option>
            @foreach($kategoris as $kategori)
                <option value="{{ $kategori }}" @selected(request('kategori') === $kategori)>{{ $kategori }}</option>
            @endforeach
        </select>
        <input name="lokasi" value="{{ request('lokasi') }}" placeholder="Lokasi" class="h-10 px-3 bg-canvas-bg rounded-lg font-body-sm text-body-sm focus:outline-none" type="text">
        <select name="status" class="h-10 px-3 bg-canvas-bg rounded-lg font-body-sm text-body-sm focus:outline-none">
            <option value="">Status Stok: Semua</option>
            <option value="aman" @selected(strtolower(request('status')) === 'aman')>Aman</option>
            <option value="hampir habis" @selected(strtolower(request('status')) === 'hampir habis')>Hampir Habis</option>
            <option value="kritis" @selected(strtolower(request('status')) === 'kritis')>Kritis</option>
        </select>
        <div class="flex gap-space-xs">
            <button type="submit" class="h-10 px-4 rounded-lg bg-sidebar-surface text-on-primary font-label-md text-label-md cursor-pointer">Filter</button>
            <a href="{{ route('barang.index') }}" class="h-10 px-4 rounded-lg bg-canvas-subtle text-text-secondary font-label-md text-label-md inline-flex items-center border border-border-subtle/50">Reset</a>
        </div>
    </form>

    <div class="bg-card-surface rounded-xl shadow-sm border border-border-subtle/50 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse min-w-[900px]">
                <thead>
                    <tr class="bg-canvas-subtle text-text-muted font-label-sm text-label-sm uppercase tracking-wider border-b border-border-subtle/50">
                        <th class="py-3 px-space-md">Minuman</th>
                        <th class="py-3 px-3">Kategori</th>
                        <th class="py-3 px-3">Lokasi</th>
                        <th class="py-3 px-3 text-right">Ukuran</th>
                        <th class="py-3 px-3 text-right">Stok</th>
                        <th class="py-3 px-3 text-right">Volume</th>
                        <th class="py-3 px-3 text-center">Status</th>
                    </tr>
                </thead>
                <tbody class="font-body-md text-body-md divide-y divide-border-subtle/40 text-text-primary">
                    @forelse($barangs as $item)
                        @php
                            $status = $item->status_label;
                            $menipis = $status !== 'Aman';
                        @endphp
                        <tr class="transition-colors {{ $menipis ? 'row-alert bg-status-danger-bg/40' : '' }}">
                            <td class="py-3 px-space-md">
                                <span class="block font-semibold">{{ $item->nama_barang }}</span>
                                <span class="block font-tabular-data text-body-sm text-text-muted">SKU: {{ $item->kode_barang }} • {{ $item->brand ?: 'Brand belum dicatat' }}</span>
                            </td>
                            <td class="py-3 px-3 text-text-secondary">{{ $item->kategori }}</td>
                            <td class="py-3 px-3 text-text-secondary">{{ $item->lokasi ?: 'Belum ditentukan' }}</td>
                            <td class="py-3 px-3 text-right font-tabular-data">{{ $item->ukuran_ml ?? 700 }} ml</td>
                            <td class="py-3 px-3 text-right font-tabular-data font-semibold {{ $menipis ? 'text-status-danger' : '' }}">{{ $item->stok }} btl <span class="font-normal text-text-muted">/ min {{ $item->stok_minimum }}</span></td>
                            <td class="py-3 px-3 text-right font-tabular-data text-text-secondary">{{ number_format($item->volume_ml, 0, ',', '.') }} ml</td>
                            <td class="py-3 px-3 text-center">
                                @if($menipis)
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-status-danger-bg text-status-danger font-label-sm text-label-sm">
                                        <span class="material-symbols-outlined text-body-sm">warning</span>{{ $status }}
                                    </span>
                                @else
                                    <span class="inline-flex px-2.5 py-0.5 rounded-full bg-status-safe-bg text-secondary font-label-sm text-label-sm">{{ $status }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-8 text-center text-text-muted">Tidak ada minuman ditemukan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($barangs->hasPages())
            <div class="border-t border-border-subtle p-space-md">{{ $barangs->links() }}</div>
        @endif
    </div>
</div>
@endsection
