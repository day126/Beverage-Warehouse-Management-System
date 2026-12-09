@extends('layouts.app')

@section('title', 'Input Barang Masuk | BevWMS')

@section('content')
<div class="w-full max-w-3xl mx-auto px-margin py-margin">
    <div class="flex items-center justify-between mb-margin">
        <div class="flex flex-col">
            <h1 class="font-headline-xl text-headline-xl text-text-primary tracking-tight">Input Barang Masuk</h1>
            <p class="font-body-md text-body-md text-text-secondary mt-0.5">Catat penerimaan minuman ke gudang. Stok akan bertambah otomatis.</p>
        </div>
        <a href="{{ route('transaksi.index', ['jenis' => 'masuk']) }}" class="inline-flex items-center gap-space-xs px-4 py-2 rounded-lg bg-canvas-subtle hover:bg-canvas-bg text-text-secondary font-label-md text-label-md transition-colors border border-border-subtle/50">
            <span class="material-symbols-outlined text-body-md">history</span>
            Riwayat Barang Masuk
        </a>
    </div>

    <div class="bg-card-surface rounded-xl shadow-sm border border-border-subtle/60 overflow-hidden">
        <form action="{{ route('transaksi.masuk.store') }}" method="POST" class="p-space-lg space-y-space-md">
            @csrf
            <input type="hidden" name="submission_token" value="{{ $submissionToken }}">

            <div>
                <label class="block font-label-md text-label-md text-text-primary mb-1">Minuman <span class="text-status-danger">*</span></label>
                <select name="barang_id" required class="w-full h-10 px-3 bg-canvas-bg rounded-lg font-body-sm text-body-sm focus:outline-none border border-border-subtle/60">
                    <option value="">-- Pilih Minuman --</option>
                    @foreach($barangs as $b)
                        <option value="{{ $b->id }}" @selected((int) old('barang_id') === $b->id)>{{ $b->nama_barang }} (Stok: {{ $b->stok }} btl)</option>
                    @endforeach
                </select>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-space-md">
                <div>
                    <label class="block font-label-md text-label-md text-text-primary mb-1">Jumlah Botol Masuk <span class="text-status-danger">*</span></label>
                    <input name="jumlah" required min="1" type="number" value="{{ old('jumlah', 1) }}" class="w-full h-10 px-3 bg-canvas-bg rounded-lg font-tabular-data text-body-sm focus:outline-none border border-border-subtle/60"/>
                </div>
                <div>
                    <label class="block font-label-md text-label-md text-text-primary mb-1">Tanggal Masuk <span class="text-status-danger">*</span></label>
                    <input name="tanggal" required type="date" max="{{ now()->toDateString() }}" value="{{ old('tanggal', now()->toDateString()) }}" class="w-full h-10 px-3 bg-canvas-bg rounded-lg font-body-sm text-body-sm focus:outline-none border border-border-subtle/60"/>
                </div>
            </div>

            <div>
                <label class="block font-label-md text-label-md text-text-primary mb-1">Nomor Referensi / Nota</label>
                <input name="referensi" type="text" value="{{ old('referensi') }}" placeholder="INV-0001" class="w-full h-10 px-3 bg-canvas-bg rounded-lg font-body-sm text-body-sm focus:outline-none border border-border-subtle/60"/>
            </div>

            <div>
                <label class="block font-label-md text-label-md text-text-primary mb-1">Catatan</label>
                <textarea name="keterangan" rows="3" class="w-full p-3 bg-canvas-bg rounded-lg font-body-sm text-body-sm focus:outline-none border border-border-subtle/60">{{ old('keterangan') }}</textarea>
            </div>

            <div class="pt-4 border-t border-border-subtle/60 flex justify-end">
                <button type="submit" class="inline-flex items-center gap-space-xs px-space-lg py-2 rounded-lg bg-sidebar-surface text-on-primary hover:bg-sidebar-base font-label-md text-label-md font-semibold shadow-sm cursor-pointer">
                    <span class="material-symbols-outlined text-body-md">check</span>
                    Simpan Barang Masuk
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
