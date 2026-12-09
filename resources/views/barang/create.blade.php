@extends('layouts.app')

@section('title', 'Tambah Minuman | BevWMS')

@section('content')
<div class="w-full max-w-4xl mx-auto px-margin py-margin">
    <div class="flex items-center justify-between mb-margin">
        <div class="flex flex-col">
            <div class="flex items-center gap-space-xs text-body-sm text-text-muted">
                <a href="{{ route('kelola-barang.index') }}" class="hover:text-secondary transition-colors">Kelola Barang</a>
                <span>/</span>
                <span class="text-text-primary font-medium">Tambah Baru</span>
            </div>
            <h1 class="font-headline-xl text-headline-xl text-text-primary mt-1 tracking-tight">Tambah Minuman Baru</h1>
            <p class="font-body-md text-body-md text-text-secondary mt-0.5">Registrasi minuman baru, ukuran botol, stok awal, dan par level.</p>
        </div>
        <a href="{{ route('kelola-barang.index') }}" class="inline-flex items-center gap-space-xs px-4 py-2 rounded-lg bg-canvas-subtle hover:bg-canvas-bg text-text-secondary transition-colors font-label-md text-label-md border border-border-subtle/50">
            <span class="material-symbols-outlined text-body-md">arrow_back</span>
            Kembali
        </a>
    </div>

    <div class="bg-card-surface rounded-xl shadow-sm border border-border-subtle/60 overflow-hidden">
        @include('barang.form', ['barang' => new \App\Models\Barang])
    </div>
</div>
@endsection
