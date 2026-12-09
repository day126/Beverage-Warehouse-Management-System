@extends('layouts.app')

@section('title', $report['title'].' | BevWMS')

@section('content')
@php $stokMinimums = in_array('stok_akhir', array_column($report['columns'], 'key'), true) ? \App\Models\Barang::withTrashed()->pluck('stok_minimum', 'kode_barang') : collect(); @endphp
<div class="w-full max-w-6xl mx-auto px-margin py-margin">
    <div class="mb-margin">
        <a href="{{ route('laporan.index') }}" class="text-body-sm text-text-muted hover:text-secondary">&larr; Semua Laporan</a>
        <h1 class="font-headline-xl text-headline-xl text-text-primary mt-1 tracking-tight">{{ $report['title'] }}</h1>
        @if($meta['period'])
            <p class="font-body-md text-body-md text-text-secondary mt-0.5">Dicetak oleh {{ auth()->user()->name }} &bull; Periode {{ \Carbon\Carbon::parse($filters['start'])->format('d/m/Y') }} s/d {{ \Carbon\Carbon::parse($filters['end'])->format('d/m/Y') }}</p>
        @endif
    </div>

    @include('laporan._filters')

    <div class="grid grid-cols-2 md:grid-cols-4 gap-space-md mb-space-md">
        @foreach($report['summary'] as $label => $value)
            <div class="bg-card-surface rounded-xl border border-border-subtle/60 p-space-md">
                <div class="font-label-md text-label-md text-text-muted">{{ $label }}</div>
                <div class="font-headline-md text-headline-md font-semibold text-text-primary">{{ $value }}</div>
            </div>
        @endforeach
    </div>

    <div class="bg-card-surface rounded-xl shadow-sm border border-border-subtle/60 overflow-x-auto">
        <table class="w-full text-left">
            <thead class="bg-canvas-subtle">
                <tr>
                    @foreach($report['columns'] as $col)
                        <th class="px-4 py-3 font-label-md text-label-md text-text-secondary {{ $col['type'] === 'text' ? '' : 'text-right' }}">{{ $col['label'] }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse($report['rows'] as $row)
                    @php $lowStock = isset($row['kode_barang'], $row['stok_akhir']) && ($stokMinimums[$row['kode_barang']] ?? null) !== null && $row['stok_akhir'] <= $stokMinimums[$row['kode_barang']]; @endphp
                    <tr class="border-t border-border-subtle/40 {{ $lowStock ? 'row-alert' : '' }}">
                        @foreach($report['columns'] as $col)
                            <td class="px-4 py-2 font-body-sm text-body-sm text-text-primary {{ $col['type'] === 'text' ? '' : 'text-right font-tabular-data' }}">{{ \App\Support\LaporanBuilder::format($row[$col['key']] ?? null, $col['type']) }}@if($lowStock && $col['key'] === 'stok_akhir') <span class="inline-flex items-center gap-0.5 rounded-full bg-[#fee2e2] px-2 py-0.5 text-xs font-semibold text-[#dc2626]"><span class="material-symbols-outlined text-sm">warning</span>Menipis</span>@endif</td>
                        @endforeach
                    </tr>
                @empty
                    <tr><td colspan="{{ count($report['columns']) }}" class="px-4 py-8 text-center text-text-muted">Tidak ada data.</td></tr>
                @endforelse
            </tbody>
            @if($report['footer'])
                <tfoot class="bg-canvas-subtle">
                    @foreach($report['footer'] as $label => $value)
                        <tr>
                            <td colspan="{{ count($report['columns']) - 1 }}" class="px-4 py-3 text-right font-label-md text-label-md font-semibold">{{ $label }}</td>
                            <td class="px-4 py-3 text-right font-tabular-data font-semibold">{{ $value }}</td>
                        </tr>
                    @endforeach
                </tfoot>
            @endif
        </table>
    </div>
</div>
@endsection
