@extends('layouts.app')

@section('title', 'Resep Cocktail | Smart WMS Minuman & Bar ERP')

@section('content')
<div class="w-full space-y-gutter px-margin py-margin">
    <div class="flex flex-col gap-gutter sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="font-label-sm text-label-sm uppercase tracking-wide text-secondary">Resep berbasis inventaris</p>
            <h1 class="font-headline-xl text-headline-xl text-text-primary">Resep Cocktail</h1>
            <p class="font-body-md text-body-md text-text-secondary">Komposisi mengacu pada barang inventaris. Biaya hanya dihitung dari HPP dan satuan yang tersedia.</p>
        </div>
        @can('manage-master-data')
            <a href="{{ route('resep.create') }}" class="inline-flex h-10 items-center justify-center gap-space-xs rounded-lg bg-sidebar-surface px-space-md font-label-md text-label-md text-on-primary hover:bg-sidebar-base">
                <span class="material-symbols-outlined">add</span> Tambah Resep
            </a>
        @endcan
    </div>

    <div class="grid gap-gutter lg:grid-cols-12">
        <section class="space-y-space-sm lg:col-span-5">
            <div class="flex items-center justify-between px-space-xs">
                <h2 class="font-label-md text-label-md text-text-secondary">Katalog ({{ $recipes->count() }})</h2>
                <span class="font-body-sm text-body-sm text-text-muted">Rata-rata beverage cost: {{ $avgBeverageCost ?? 'Belum tersedia' }}</span>
            </div>
            @forelse($recipes as $recipe)
                <a href="{{ route('resep.index', ['recipe' => $recipe->id]) }}" class="block rounded-xl border p-space-md transition-colors {{ $selectedRecipe?->is($recipe) ? 'border-primary-container bg-canvas-subtle' : 'border-border-subtle bg-card-surface hover:bg-canvas-subtle' }}">
                    <div class="flex items-start justify-between gap-space-sm">
                        <div class="min-w-0">
                            <p class="font-label-md text-label-md text-text-primary">{{ $recipe->name }}</p>
                            <p class="font-body-sm text-body-sm text-text-muted">{{ $recipe->code }}{{ $recipe->category ? ' · '.$recipe->category : '' }}</p>
                        </div>
                        <span class="shrink-0 rounded-full px-2 py-1 font-label-sm text-label-sm {{ $recipe->is_active ? 'bg-status-safe-bg text-secondary' : 'bg-canvas-subtle text-text-muted' }}">
                            {{ $recipe->is_active ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </div>
                    <div class="mt-3 flex flex-wrap gap-space-md font-body-sm text-body-sm text-text-secondary">
                        <span>{{ $recipe->ingredients->count() }} bahan</span>
                        <span>HPP: {{ $recipe->cost_total === null ? 'Belum dapat dihitung' : 'Rp '.number_format($recipe->cost_total, 0, ',', '.') }}</span>
                    </div>
                </a>
            @empty
                <div class="rounded-xl border border-dashed border-border-strong bg-card-surface p-space-lg text-center">
                    <p class="font-label-md text-label-md text-text-primary">Belum ada resep</p>
                    <p class="mt-1 font-body-sm text-body-sm text-text-secondary">Tambahkan resep dan pilih bahan yang benar-benar terdaftar pada inventaris.</p>
                </div>
            @endforelse
            @if ($recipes->hasPages())
                <div class="pt-2">
                    {{ $recipes->links() }}
                </div>
            @endif
        </section>

        <section class="min-w-0 space-y-space-md rounded-xl border border-border-subtle bg-card-surface p-space-lg shadow-sm lg:col-span-7">
            @if($selectedRecipe)
                <div class="flex flex-col gap-space-sm sm:flex-row sm:items-start sm:justify-between">
                    <div>
                        <p class="font-body-sm text-body-sm text-text-muted">{{ $selectedRecipe->code }} · {{ $selectedRecipe->category ?: 'Tanpa kategori' }}</p>
                        <h2 class="font-headline-lg text-headline-lg text-text-primary">{{ $selectedRecipe->name }}</h2>
                        <p class="font-body-sm text-body-sm text-text-secondary">
                            {{ $selectedRecipe->glassware ?: 'Gelas belum ditentukan' }}
                            @if($selectedRecipe->method) · {{ $selectedRecipe->method }} @endif
                        </p>
                    </div>
                    <div class="flex shrink-0 gap-space-xs">
                        @can('manage-master-data')
                            <a href="{{ route('resep.edit', $selectedRecipe) }}" class="rounded-lg border border-border-subtle px-3 py-2 font-label-sm text-label-sm text-text-secondary hover:bg-canvas-subtle">Edit</a>
                        @endcan
                        @can('delete-master')
                            <form action="{{ route('resep.destroy', $selectedRecipe) }}" method="POST" onsubmit="return confirm('Hapus resep ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="rounded-lg border border-status-danger/30 px-3 py-2 font-label-sm text-label-sm text-status-danger hover:bg-status-danger-bg">Hapus</button>
                            </form>
                        @endcan
                    </div>
                </div>

                <div class="grid gap-space-sm sm:grid-cols-3">
                    <div class="rounded-lg bg-canvas-subtle p-space-md">
                        <p class="font-body-sm text-body-sm text-text-muted">Harga jual</p>
                        <p class="font-label-md text-label-md text-text-primary">{{ $selectedRecipe->sale_price === null ? 'Tidak diatur' : 'Rp '.number_format((float) $selectedRecipe->sale_price, 0, ',', '.') }}</p>
                    </div>
                    <div class="rounded-lg bg-canvas-subtle p-space-md">
                        <p class="font-body-sm text-body-sm text-text-muted">HPP bahan</p>
                        <p class="font-label-md text-label-md text-text-primary">{{ $selectedRecipe->cost_total === null ? 'Belum dapat dihitung' : 'Rp '.number_format($selectedRecipe->cost_total, 0, ',', '.') }}</p>
                    </div>
                    <div class="rounded-lg bg-canvas-subtle p-space-md">
                        <p class="font-body-sm text-body-sm text-text-muted">Beverage cost</p>
                        <p class="font-label-md text-label-md text-text-primary">{{ $selectedRecipe->beverage_cost_percent === null ? 'Belum dapat dihitung' : number_format($selectedRecipe->beverage_cost_percent, 1, ',', '.').'%' }}</p>
                    </div>
                </div>

                <div class="overflow-x-auto rounded-lg border border-border-subtle">
                    <table class="w-full min-w-[560px] text-left">
                        <thead class="bg-canvas-subtle font-label-sm text-label-sm uppercase text-text-muted">
                            <tr>
                                <th class="px-space-md py-3">Bahan inventaris</th>
                                <th class="px-space-md py-3 text-right">Jumlah</th>
                                <th class="px-space-md py-3">Satuan</th>
                                <th class="px-space-md py-3 text-right">Biaya aktual</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border-subtle font-body-md text-body-md">
                            @foreach($selectedRecipe->ingredients as $ingredient)
                                <tr>
                                    <td class="px-space-md py-3">
                                        <span class="font-label-md text-label-md text-text-primary">{{ $ingredient->barang->nama_barang }}</span>
                                        <span class="block text-body-sm text-text-muted">{{ $ingredient->barang->kode_barang }}</span>
                                    </td>
                                    <td class="px-space-md py-3 text-right tabular-nums">{{ rtrim(rtrim($ingredient->quantity, '0'), '.') }}</td>
                                    <td class="px-space-md py-3">{{ $ingredient->unit }}</td>
                                    <td class="px-space-md py-3 text-right">
                                        {{ $ingredient->cost === null ? 'HPP/unit belum tersedia' : 'Rp '.number_format($ingredient->cost, 0, ',', '.') }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if($selectedRecipe->garnish)
                    <p class="font-body-sm text-body-sm text-text-secondary">Garnish: {{ $selectedRecipe->garnish }}</p>
                @endif
                <p class="rounded-lg border border-status-warning/30 bg-status-warning-bg p-space-md font-body-sm text-body-sm text-text-secondary">
                    Resep hanya menyimpan komposisi dan perhitungan biaya dari HPP inventaris. Tidak ada pemotongan stok otomatis karena belum ada alur pesanan POS yang memanggil resep.
                </p>
            @else
                <div class="flex min-h-64 flex-col items-center justify-center text-center">
                    <span class="material-symbols-outlined text-4xl text-text-muted">local_bar</span>
                    <p class="mt-2 font-label-md text-label-md text-text-primary">Pilih atau tambahkan resep</p>
                </div>
            @endif
        </section>
    </div>
</div>
@endsection
