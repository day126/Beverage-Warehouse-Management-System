{{-- Filter bar bersama untuk laporan --}}
<form method="GET" action="{{ route('laporan.show', $type) }}" class="bg-card-surface rounded-xl border border-border-subtle/60 p-space-md mb-space-md flex flex-wrap items-end gap-space-md">
    @if($type === 'bulanan')
        <div>
            <label for="bulan" class="block font-label-md text-label-md text-text-primary mb-1">Bulan dan Tahun</label>
            <input id="bulan" type="month" name="bulan" required min="1000-01" max="9998-12" value="{{ substr($filters['start'], 0, 7) }}" class="h-10 px-3 bg-canvas-bg rounded-lg font-body-sm text-body-sm border border-border-subtle/60"/>
        </div>
    @elseif($meta['period'])
        <div>
            <label class="block font-label-md text-label-md text-text-primary mb-1">Tanggal Mulai</label>
            <input type="date" name="start" value="{{ $filters['start'] }}" class="h-10 px-3 bg-canvas-bg rounded-lg font-body-sm text-body-sm border border-border-subtle/60"/>
        </div>
        <div>
            <label class="block font-label-md text-label-md text-text-primary mb-1">Tanggal Selesai</label>
            <input type="date" name="end" value="{{ $filters['end'] }}" class="h-10 px-3 bg-canvas-bg rounded-lg font-body-sm text-body-sm border border-border-subtle/60"/>
        </div>
    @endif
    @if($meta['kategori'])
        <div>
            <label class="block font-label-md text-label-md text-text-primary mb-1">Kategori</label>
            <select name="kategori" class="h-10 px-3 bg-canvas-bg rounded-lg font-body-sm text-body-sm border border-border-subtle/60">
                <option value="">Semua Kategori</option>
                @foreach($kategoris as $k)
                    <option value="{{ $k }}" @selected($filters['kategori'] === $k)>{{ $k }}</option>
                @endforeach
            </select>
        </div>
    @endif
    @if($type === 'kartu-stok')
        <div>
            <label class="block font-label-md text-label-md text-text-primary mb-1">Barang</label>
            <select name="barang_id" class="h-10 px-3 bg-canvas-bg rounded-lg font-body-sm text-body-sm border border-border-subtle/60">
                <option value="">Pilih barang</option>
                @foreach($barangs as $barang)
                    <option value="{{ $barang->id }}" @selected($filters['barang_id'] === $barang->id)>{{ $barang->nama_barang }} ({{ $barang->kode_barang }}){{ $barang->trashed() ? ' - arsip' : '' }}</option>
                @endforeach
            </select>
        </div>
    @endif
    @if($meta['limit'])
        <div>
            <label class="block font-label-md text-label-md text-text-primary mb-1">Tampilkan</label>
            <select name="limit" class="h-10 px-3 bg-canvas-bg rounded-lg font-body-sm text-body-sm border border-border-subtle/60">
                <option value="10" @selected($filters['limit'] === 10)>Top 10</option>
                <option value="20" @selected($filters['limit'] === 20)>Top 20</option>
            </select>
        </div>
    @endif
    <button type="submit" class="h-10 px-space-lg rounded-lg bg-sidebar-surface text-on-primary font-label-md text-label-md font-semibold cursor-pointer">Terapkan</button>
    @can('export-laporan')
        <div class="ml-auto flex gap-space-sm">
            <a href="{{ route('laporan.show', array_merge(['type' => $type, 'export' => 'pdf'], request()->query())) }}" class="inline-flex items-center gap-space-xs h-10 px-4 rounded-lg bg-canvas-subtle border border-border-subtle/50 font-label-md text-label-md text-text-secondary">
                <span class="material-symbols-outlined text-body-md">picture_as_pdf</span> PDF
            </a>
            <a href="{{ route('laporan.show', array_merge(['type' => $type, 'export' => 'csv'], request()->query())) }}" class="inline-flex items-center gap-space-xs h-10 px-4 rounded-lg bg-canvas-subtle border border-border-subtle/50 font-label-md text-label-md text-text-secondary">
                <span class="material-symbols-outlined text-body-md">table_view</span> Excel (CSV)
            </a>
        </div>
    @endcan
</form>
