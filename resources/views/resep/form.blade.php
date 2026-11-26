@extends('layouts.app')

@section('title', ($recipe->exists ? 'Edit' : 'Tambah').' Resep | Smart WMS Minuman & Bar ERP')

@section('content')
@php
    $ingredientRows = old('ingredients', $recipe->exists
        ? $recipe->ingredients->map(fn ($ingredient) => [
            'barang_id' => $ingredient->barang_id,
            'quantity' => $ingredient->quantity,
            'unit' => $ingredient->unit,
        ])->all()
        : [['barang_id' => '', 'quantity' => '', 'unit' => 'ml']]);
    $ingredientIndexes = array_map('intval', array_keys($ingredientRows));
    $nextIngredientIndex = $ingredientIndexes === [] ? 0 : max($ingredientIndexes) + 1;
@endphp
<div class="mx-auto w-full max-w-4xl space-y-space-md px-margin py-margin">
    <div>
        <a href="{{ route('resep.index') }}" class="font-body-sm text-body-sm text-secondary hover:underline">← Kembali ke resep</a>
        <h1 class="mt-2 font-headline-xl text-headline-xl text-text-primary">{{ $recipe->exists ? 'Edit Resep' : 'Tambah Resep' }}</h1>
    </div>

    <form action="{{ $recipe->exists ? route('resep.update', $recipe) : route('resep.store') }}" method="POST" class="space-y-space-md rounded-xl border border-border-subtle bg-card-surface p-space-lg shadow-sm">
        @csrf
        @if($recipe->exists)
            @method('PUT')
        @endif

        <div class="grid gap-space-md sm:grid-cols-2">
            <div>
                <label for="code" class="mb-1 block font-label-md text-label-md text-text-primary">Kode resep *</label>
                <input id="code" name="code" required maxlength="255" value="{{ old('code', $recipe->code) }}" class="h-10 w-full rounded-lg border border-border-subtle bg-canvas-bg px-3 text-body-md focus:border-secondary focus:outline-none">
            </div>
            <div>
                <label for="name" class="mb-1 block font-label-md text-label-md text-text-primary">Nama resep *</label>
                <input id="name" name="name" required maxlength="255" value="{{ old('name', $recipe->name) }}" class="h-10 w-full rounded-lg border border-border-subtle bg-canvas-bg px-3 text-body-md focus:border-secondary focus:outline-none">
            </div>
            <div>
                <label for="category" class="mb-1 block font-label-md text-label-md text-text-primary">Kategori</label>
                <input id="category" name="category" maxlength="100" value="{{ old('category', $recipe->category) }}" class="h-10 w-full rounded-lg border border-border-subtle bg-canvas-bg px-3 text-body-md focus:border-secondary focus:outline-none">
            </div>
            <div>
                <label for="sale_price" class="mb-1 block font-label-md text-label-md text-text-primary">Harga jual (opsional)</label>
                <input id="sale_price" name="sale_price" type="number" min="0" step="0.01" value="{{ old('sale_price', $recipe->sale_price) }}" class="h-10 w-full rounded-lg border border-border-subtle bg-canvas-bg px-3 text-body-md focus:border-secondary focus:outline-none">
            </div>
            <div>
                <label for="glassware" class="mb-1 block font-label-md text-label-md text-text-primary">Gelas</label>
                <input id="glassware" name="glassware" maxlength="255" value="{{ old('glassware', $recipe->glassware) }}" class="h-10 w-full rounded-lg border border-border-subtle bg-canvas-bg px-3 text-body-md focus:border-secondary focus:outline-none">
            </div>
            <div>
                <label for="method" class="mb-1 block font-label-md text-label-md text-text-primary">Metode</label>
                <input id="method" name="method" maxlength="255" value="{{ old('method', $recipe->method) }}" class="h-10 w-full rounded-lg border border-border-subtle bg-canvas-bg px-3 text-body-md focus:border-secondary focus:outline-none">
            </div>
            <div class="sm:col-span-2">
                <label for="garnish" class="mb-1 block font-label-md text-label-md text-text-primary">Garnish</label>
                <input id="garnish" name="garnish" maxlength="255" value="{{ old('garnish', $recipe->garnish) }}" class="h-10 w-full rounded-lg border border-border-subtle bg-canvas-bg px-3 text-body-md focus:border-secondary focus:outline-none">
            </div>
        </div>

        <label class="inline-flex items-center gap-space-sm font-body-md text-body-md text-text-primary">
            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $recipe->exists ? $recipe->is_active : true))>
            Resep aktif
        </label>

        <section class="space-y-space-sm border-t border-border-subtle pt-space-md">
            <div class="flex items-center justify-between gap-space-sm">
                <div>
                    <h2 class="font-headline-md text-headline-md text-text-primary">Komposisi bahan</h2>
                    <p class="font-body-sm text-body-sm text-text-secondary">Jumlah harus memakai satuan yang sesuai dengan HPP barang, misalnya ml atau satuan barang.</p>
                </div>
                <button id="addIngredient" type="button" class="shrink-0 rounded-lg border border-border-subtle px-3 py-2 font-label-sm text-label-sm text-text-secondary hover:bg-canvas-subtle">Tambah bahan</button>
            </div>

            <div id="ingredients" data-next-index="{{ $nextIngredientIndex }}" class="space-y-space-sm">
                @foreach($ingredientRows as $index => $row)
                    <div class="ingredient-row grid gap-space-sm rounded-lg border border-border-subtle p-space-sm sm:grid-cols-[minmax(0,2fr)_1fr_1fr_auto]">
                        <select name="ingredients[{{ $index }}][barang_id]" required class="h-10 min-w-0 rounded-lg border border-border-subtle bg-canvas-bg px-2 text-body-sm">
                            <option value="">Pilih bahan inventaris</option>
                            @foreach($barangs as $barang)
                                <option value="{{ $barang->id }}" @selected(($row['barang_id'] ?? '') == $barang->id)>{{ $barang->kode_barang }} — {{ $barang->nama_barang }}</option>
                            @endforeach
                        </select>
                        <input name="ingredients[{{ $index }}][quantity]" type="number" min="0.001" step="0.001" required placeholder="Jumlah" value="{{ $row['quantity'] ?? '' }}" class="h-10 min-w-0 rounded-lg border border-border-subtle bg-canvas-bg px-2 text-body-sm">
                        <input name="ingredients[{{ $index }}][unit]" maxlength="50" required placeholder="Satuan (ml)" value="{{ $row['unit'] ?? 'ml' }}" class="h-10 min-w-0 rounded-lg border border-border-subtle bg-canvas-bg px-2 text-body-sm">
                        <button type="button" class="remove-ingredient rounded-lg px-2 text-status-danger hover:bg-status-danger-bg" aria-label="Hapus baris bahan">Hapus</button>
                    </div>
                @endforeach
            </div>
        </section>

        <p class="rounded-lg border border-status-warning/30 bg-status-warning-bg p-space-md font-body-sm text-body-sm text-text-secondary">
            Biaya resep hanya ditampilkan jika HPP barang tersimpan dan satuannya dapat dikonversi. Menyimpan resep tidak mengubah stok.
        </p>

        <div class="flex justify-end gap-space-sm border-t border-border-subtle pt-space-md">
            <a href="{{ route('resep.index') }}" class="rounded-lg border border-border-subtle px-space-md py-2 font-label-md text-label-md text-text-secondary">Batal</a>
            <button type="submit" class="rounded-lg bg-sidebar-surface px-space-md py-2 font-label-md text-label-md text-on-primary hover:bg-sidebar-base">Simpan Resep</button>
        </div>
    </form>
</div>
<template id="ingredientTemplate">
    <div class="ingredient-row grid gap-space-sm rounded-lg border border-border-subtle p-space-sm sm:grid-cols-[minmax(0,2fr)_1fr_1fr_auto]">
        <select data-field="barang_id" required class="h-10 min-w-0 rounded-lg border border-border-subtle bg-canvas-bg px-2 text-body-sm">
            <option value="">Pilih bahan inventaris</option>
            @foreach($barangs as $barang)
                <option value="{{ $barang->id }}">{{ $barang->kode_barang }} — {{ $barang->nama_barang }}</option>
            @endforeach
        </select>
        <input data-field="quantity" type="number" min="0.001" step="0.001" required placeholder="Jumlah" class="h-10 min-w-0 rounded-lg border border-border-subtle bg-canvas-bg px-2 text-body-sm">
        <input data-field="unit" maxlength="50" required placeholder="Satuan (ml)" value="ml" class="h-10 min-w-0 rounded-lg border border-border-subtle bg-canvas-bg px-2 text-body-sm">
        <button type="button" class="remove-ingredient rounded-lg px-2 text-status-danger hover:bg-status-danger-bg" aria-label="Hapus baris bahan">Hapus</button>
    </div>
</template>
@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const rows = document.getElementById('ingredients');
            let nextIndex = Number(rows.dataset.nextIndex);
            document.getElementById('addIngredient').addEventListener('click', function () {
                const row = document.getElementById('ingredientTemplate').content.firstElementChild.cloneNode(true);
                row.querySelectorAll('[data-field]').forEach(function (field) {
                    field.name = 'ingredients[' + nextIndex + '][' + field.dataset.field + ']';
                });
                nextIndex += 1;
                rows.appendChild(row);
            });
            rows.addEventListener('click', function (event) {
                if (event.target.closest('.remove-ingredient') && rows.querySelectorAll('.ingredient-row').length > 1) {
                    event.target.closest('.ingredient-row').remove();
                }
            });
        });
    </script>
@endpush
@endsection
