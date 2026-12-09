@extends('layouts.app')

@section('title', 'Kelola Barang | BevWMS')

@section('content')
<div class="w-full px-margin py-margin">
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-space-md mb-margin">
        <div>
            <h1 class="font-headline-xl text-headline-xl text-text-primary tracking-tight">Kelola Barang</h1>
            <p class="font-body-md text-body-md text-text-secondary mt-0.5">Tambah, ubah, dan hapus data master minuman.</p>
        </div>
        <a href="{{ route('barang.create') }}" class="inline-flex items-center gap-space-xs px-space-lg py-2 rounded-lg bg-sidebar-surface text-on-primary hover:bg-sidebar-base transition-all shadow-sm">
            <span class="material-symbols-outlined text-body-lg">add</span>
            <span class="font-label-md text-label-md">Tambah Barang Baru</span>
        </a>
    </div>

    <form method="GET" action="{{ route('kelola-barang.index') }}" class="bg-card-surface rounded-xl shadow-sm border border-border-subtle/50 p-space-md mb-margin flex gap-space-sm">
        <input name="search" value="{{ request('search') }}" placeholder="Cari nama, SKU, kategori..." class="flex-1 h-10 px-3 bg-canvas-bg rounded-lg font-body-sm text-body-sm focus:outline-none" type="text">
        <button type="submit" class="h-10 px-4 rounded-lg bg-sidebar-surface text-on-primary font-label-md text-label-md cursor-pointer">Cari</button>
        <a href="{{ route('kelola-barang.index') }}" class="h-10 px-4 rounded-lg bg-canvas-subtle text-text-secondary font-label-md text-label-md inline-flex items-center border border-border-subtle/50">Reset</a>
    </form>

    <div class="bg-card-surface rounded-xl shadow-sm border border-border-subtle/50 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse min-w-[860px]">
                <thead>
                    <tr class="bg-canvas-subtle text-text-muted font-label-sm text-label-sm uppercase tracking-wider border-b border-border-subtle/50">
                        <th class="py-3 px-space-md">SKU</th>
                        <th class="py-3 px-3">Nama Barang</th>
                        <th class="py-3 px-3">Kategori</th>
                        <th class="py-3 px-3">Satuan</th>
                        <th class="py-3 px-3 text-right">Stok</th>
                        <th class="py-3 px-3 text-right">Stok Min.</th>
                        <th class="py-3 px-space-md text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="font-body-md text-body-md divide-y divide-border-subtle/40 text-text-primary">
                    @forelse($barangs as $item)
                        <tr class="{{ $item->stok <= $item->stok_minimum ? 'row-alert' : '' }}">
                            <td class="py-3 px-space-md font-tabular-data text-text-secondary">{{ $item->kode_barang }}</td>
                            <td class="py-3 px-3 font-semibold">{{ $item->nama_barang }}@if($item->stok <= $item->stok_minimum) <span class="ml-1 inline-flex items-center gap-0.5 rounded-full bg-[#fee2e2] px-2 py-0.5 text-xs font-semibold text-[#dc2626]"><span class="material-symbols-outlined text-sm">warning</span>Menipis</span>@endif</td>
                            <td class="py-3 px-3 text-text-secondary">{{ $item->kategori }}</td>
                            <td class="py-3 px-3 text-text-secondary">{{ $item->satuan }}</td>
                            <td class="py-3 px-3 text-right font-tabular-data">{{ $item->stok }}</td>
                            <td class="py-3 px-3 text-right font-tabular-data text-text-secondary">{{ $item->stok_minimum }}</td>
                            <td class="py-3 px-space-md">
                                <div class="flex justify-end items-center gap-space-xs">
                                    <a href="{{ route('barang.edit', $item) }}" title="Edit" aria-label="Edit {{ $item->nama_barang }}" class="h-9 w-9 inline-flex items-center justify-center rounded-lg border border-amber-300 bg-amber-50 text-amber-600 hover:bg-amber-100"><span class="material-symbols-outlined text-base">edit</span></a>
                                    <form action="{{ route('barang.destroy', $item) }}" method="POST" onsubmit="return confirm('Hapus barang ini? Barang tidak tampil di daftar, tetapi riwayat transaksinya tetap disimpan.')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" title="Hapus barang (riwayat tetap disimpan)" aria-label="Hapus {{ $item->nama_barang }}" class="h-9 w-9 inline-flex items-center justify-center rounded-lg border border-red-300 bg-red-50 text-[#dc2626] hover:bg-red-100 cursor-pointer"><span class="material-symbols-outlined text-base">delete</span></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-8 text-center text-text-muted">Belum ada data barang.</td></tr>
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
