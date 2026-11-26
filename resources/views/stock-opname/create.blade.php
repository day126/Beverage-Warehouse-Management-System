@extends('layouts.app')

@section('title', 'Catat Stock Opname | Smart WMS Minuman & Bar ERP')

@section('content')
<div class="mx-auto w-full max-w-3xl px-margin py-margin">
    <div class="mb-margin">
        <a href="{{ route('stock-opname.index') }}" class="font-body-sm text-body-sm text-secondary hover:underline">← Kembali ke riwayat</a>
        <h1 class="mt-2 font-headline-xl text-headline-xl text-text-primary">Pencocokan Stok Fisik</h1>
        <p class="font-body-md text-body-md text-text-secondary">Stok sistem dikunci dan dibaca kembali saat simpan supaya selisih dihitung dari nilai terkini.</p>
    </div>

    <form action="{{ route('stock-opname.store') }}" method="POST" class="space-y-space-md rounded-xl border border-border-subtle bg-card-surface p-space-lg shadow-sm">
        @csrf
        <div>
            <label for="barang_id" class="mb-1 block font-label-md text-label-md text-text-primary">Barang *</label>
            <select id="barang_id" name="barang_id" required class="h-10 w-full rounded-lg border border-border-subtle bg-canvas-bg px-3 text-body-md focus:border-secondary focus:outline-none">
                <option value="">Pilih barang</option>
                @foreach($barangs as $barang)
                    <option value="{{ $barang->id }}" @selected(old('barang_id') == $barang->id)>{{ $barang->kode_barang }} — {{ $barang->nama_barang }} (stok sistem saat ini: {{ $barang->stok }} {{ $barang->satuan }})</option>
                @endforeach
            </select>
        </div>

        <div class="grid gap-space-md sm:grid-cols-2">
            <div>
                <label for="physical_stock" class="mb-1 block font-label-md text-label-md text-text-primary">Jumlah stok fisik *</label>
                <input id="physical_stock" name="physical_stock" type="number" min="0" step="1" required value="{{ old('physical_stock') }}" class="h-10 w-full rounded-lg border border-border-subtle bg-canvas-bg px-3 text-body-md focus:border-secondary focus:outline-none">
            </div>
            <div>
                <label for="checked_at" class="mb-1 block font-label-md text-label-md text-text-primary">Tanggal pemeriksaan *</label>
                <input id="checked_at" name="checked_at" type="date" required value="{{ old('checked_at', now()->toDateString()) }}" class="h-10 w-full rounded-lg border border-border-subtle bg-canvas-bg px-3 text-body-md focus:border-secondary focus:outline-none">
            </div>
        </div>

        <div>
            <label for="reason" class="mb-1 block font-label-md text-label-md text-text-primary">Alasan atau catatan pemeriksaan *</label>
            <textarea id="reason" name="reason" rows="4" maxlength="5000" required class="w-full rounded-lg border border-border-subtle bg-canvas-bg p-3 text-body-md focus:border-secondary focus:outline-none">{{ old('reason') }}</textarea>
        </div>

        <div class="rounded-lg border border-status-warning/30 bg-status-warning-bg p-space-md font-body-sm text-body-sm text-text-secondary">
            Penyimpanan akan langsung menyesuaikan stok barang ke jumlah fisik dan menambahkan catatan audit baru. Riwayat tidak dapat diubah atau dihapus.
        </div>

        <div class="flex justify-end gap-space-sm border-t border-border-subtle pt-space-md">
            <a href="{{ route('stock-opname.index') }}" class="rounded-lg border border-border-subtle px-space-md py-2 font-label-md text-label-md text-text-secondary">Batal</a>
            <button type="submit" class="rounded-lg bg-sidebar-surface px-space-md py-2 font-label-md text-label-md text-on-primary hover:bg-sidebar-base">Simpan & Sesuaikan Stok</button>
        </div>
    </form>
</div>
@endsection
