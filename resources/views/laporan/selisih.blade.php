@extends('layouts.app')

@section('title', $report['title'].' | BevWMS')

@section('content')
<div class="w-full max-w-6xl mx-auto px-margin py-margin">
    <div class="mb-margin">
        <a href="{{ route('laporan.index') }}" class="text-body-sm text-text-muted hover:text-secondary">&larr; Semua Laporan</a>
        <h1 class="font-headline-xl text-headline-xl text-text-primary mt-1 tracking-tight">{{ $report['title'] }}</h1>
        <p class="font-body-md text-body-md text-text-secondary mt-0.5">Selisih = Stok Fisik - Stok Sistem. Minus berarti kurang, plus berarti lebih.</p>
    </div>

    @include('laporan._filters')

    <div class="grid grid-cols-2 md:grid-cols-3 gap-space-md mb-space-md">
        @foreach($report['summary'] as $label => $value)
            <div class="bg-card-surface rounded-xl border border-border-subtle/60 p-space-md">
                <div class="font-label-md text-label-md text-text-muted">{{ $label }}</div>
                <div class="font-headline-md text-headline-md font-semibold text-text-primary">{{ $value }}</div>
            </div>
        @endforeach
    </div>

    <form method="POST" action="{{ route('laporan.stok-fisik.update') }}">
        @csrf
        <input type="hidden" name="kategori" value="{{ $filters['kategori'] }}">
        <div class="bg-card-surface rounded-xl shadow-sm border border-border-subtle/60 overflow-x-auto">
            <table class="w-full text-left">
                <thead class="bg-canvas-subtle">
                    <tr>
                        <th class="px-4 py-3 font-label-md text-label-md text-text-secondary">SKU</th>
                        <th class="px-4 py-3 font-label-md text-label-md text-text-secondary">Nama Barang</th>
                        <th class="px-4 py-3 font-label-md text-label-md text-text-secondary">Kategori</th>
                        <th class="px-4 py-3 font-label-md text-label-md text-text-secondary text-right">Stok Sistem</th>
                        <th class="px-4 py-3 font-label-md text-label-md text-text-secondary text-right">Stok Fisik</th>
                        <th class="px-4 py-3 font-label-md text-label-md text-text-secondary text-right">Selisih</th>
                        <th class="px-4 py-3 font-label-md text-label-md text-text-secondary">Terakhir Dicek</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($report['rows'] as $row)
                        <tr class="border-t border-border-subtle/40">
                            <td class="px-4 py-2 font-body-sm text-body-sm">{{ $row['kode_barang'] }}</td>
                            <td class="px-4 py-2 font-body-sm text-body-sm">{{ $row['nama_barang'] }}</td>
                            <td class="px-4 py-2 font-body-sm text-body-sm">{{ $row['kategori'] }}</td>
                            <td class="px-4 py-2 text-right font-tabular-data">{{ $row['stok_sistem'] }}</td>
                            <td class="px-4 py-2 text-right">
                                <input type="number" min="0" name="stok_fisik[{{ $row['id'] }}]" value="{{ old('stok_fisik.'.$row['id'], $row['stok_fisik']) }}" class="w-24 h-9 px-2 text-right bg-canvas-bg rounded-lg font-tabular-data border border-border-subtle/60"/>
                            </td>
                            <td class="px-4 py-2 text-right font-tabular-data font-semibold {{ ($row['selisih'] ?? 0) < 0 ? 'text-status-danger' : '' }}">{{ \App\Support\LaporanBuilder::format($row['selisih'], 'signed') }}</td>
                            <td class="px-4 py-2 font-body-sm text-body-sm text-text-muted">{{ $row['dicek'] ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-8 text-center text-text-muted">Tidak ada data.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="flex justify-end mt-space-md">
            <button type="submit" class="inline-flex items-center gap-space-xs px-space-lg py-2 rounded-lg bg-sidebar-surface text-on-primary font-label-md text-label-md font-semibold cursor-pointer">
                <span class="material-symbols-outlined text-body-md">save</span>
                Simpan Stok Fisik
            </button>
        </div>
    </form>
</div>
@endsection
