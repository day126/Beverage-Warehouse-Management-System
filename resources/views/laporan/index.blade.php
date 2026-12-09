@extends('layouts.app')

@section('title', 'Laporan | BevWMS')

@section('content')
<div class="w-full max-w-6xl mx-auto px-margin py-margin">
    <div class="mb-margin">
        <h1 class="font-headline-xl text-headline-xl text-text-primary tracking-tight">Laporan</h1>
        <p class="font-body-md text-body-md text-text-secondary mt-0.5">
            Pilih jenis laporan.
            @can('export-laporan')
                Laporan tersedia untuk diekspor ke PDF dan Excel (CSV).
            @else
                Unduh laporan hanya tersedia bagi Manajer Operasional.
            @endcan
        </p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-space-md">
        @foreach($types as $key => $meta)
            <a href="{{ route('laporan.show', $key) }}" class="bg-card-surface rounded-xl shadow-sm border border-border-subtle/60 p-space-lg hover:border-blue-400 hover:shadow-md transition-all flex flex-col gap-space-sm">
                <span class="material-symbols-outlined text-headline-lg text-secondary">{{ $meta['icon'] }}</span>
                <h2 class="font-headline-md text-headline-md font-semibold text-text-primary">{{ $meta['title'] }}</h2>
                <p class="font-body-sm text-body-sm text-text-secondary">{{ $meta['description'] }}</p>
            </a>
        @endforeach
    </div>
</div>
@endsection
