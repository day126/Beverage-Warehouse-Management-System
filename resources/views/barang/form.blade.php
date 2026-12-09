@php
    $isEdit = $barang->exists;
@endphp
<form action="{{ $isEdit ? route('barang.update', $barang) : route('barang.store') }}" method="POST" class="p-space-lg space-y-space-lg">
    @csrf
    @if($isEdit)
        @method('PUT')
    @endif
    <input type="hidden" name="satuan" value="{{ old('satuan', $barang->satuan ?? 'Botol') }}">

    <section class="rounded-xl border border-slate-200 bg-slate-50/60 p-5 space-y-space-md">
    <h3 class="flex items-center gap-2 text-sm font-bold text-slate-800"><span class="h-6 w-6 rounded-full bg-blue-600 text-white text-xs flex items-center justify-center">1</span>Identitas Barang</h3>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-space-md">
        <div>
            <label class="block font-label-md text-label-md text-text-primary mb-1">Kode SKU {{ $isEdit ? '' : '(opsional, otomatis berdasarkan kategori, nama, dan ukuran jika kosong)' }}</label>
            <input
                name="kode_barang"
                @if($isEdit) required readonly @endif
                class="w-full h-10 px-3 {{ $isEdit ? 'bg-canvas-subtle' : 'bg-canvas-bg' }} font-tabular-data text-body-sm text-text-primary rounded-lg border border-border-subtle/60 focus:outline-none"
                type="text"
                value="{{ old('kode_barang', $barang->kode_barang) }}"
            />
        </div>

        <div>
            <label class="block font-label-md text-label-md text-text-primary mb-1">Nama Minuman & Varian <span class="text-status-danger">*</span></label>
            <input
                name="nama_barang"
                required
                class="w-full h-10 px-3 bg-canvas-bg rounded-lg font-body-sm text-body-sm text-text-primary focus:outline-none focus:bg-canvas-subtle border border-border-subtle/60"
                placeholder="Contoh: Hendrick's Gin Scottish"
                type="text"
                value="{{ old('nama_barang', $barang->nama_barang) }}"
            />
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-space-md">
        <div>
            <label class="block font-label-md text-label-md text-text-primary mb-1">Kategori <span class="text-status-danger">*</span></label>
            <select name="kategori" class="w-full h-10 px-3 bg-canvas-bg rounded-lg font-body-sm text-body-sm text-text-primary focus:outline-none border border-border-subtle/60">
                @foreach(['Spirits', 'Liqueur', 'Wine', 'Beer', 'Mixer', 'Syrup'] as $kat)
                    <option value="{{ $kat }}" @selected(old('kategori', $barang->kategori ?? 'Spirits') === $kat)>{{ $kat }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block font-label-md text-label-md text-text-primary mb-1">Brand / Produsen</label>
            <input
                name="keterangan"
                class="w-full h-10 px-3 bg-canvas-bg rounded-lg font-body-sm text-body-sm text-text-primary focus:outline-none focus:bg-canvas-subtle border border-border-subtle/60"
                placeholder="Contoh: William Grant & Sons"
                type="text"
                value="{{ old('keterangan', $barang->keterangan) }}"
            />
        </div>
    </div>

    </section>

    <section class="rounded-xl border border-slate-200 bg-slate-50/60 p-5 space-y-space-md">
    <h3 class="flex items-center gap-2 text-sm font-bold text-slate-800"><span class="h-6 w-6 rounded-full bg-blue-600 text-white text-xs flex items-center justify-center">2</span>Stok</h3>
    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-space-md">
        <div>
            <label class="block font-label-md text-label-md text-text-primary mb-1">Ukuran Botol (ml) <span class="text-status-danger">*</span></label>
            <input
                name="ukuran_ml"
                required
                min="1"
                class="w-full h-10 px-3 bg-canvas-bg rounded-lg font-tabular-data text-body-sm text-text-primary focus:outline-none border border-border-subtle/60"
                type="number"
                value="{{ old('ukuran_ml', $isEdit ? $barang->ukuran_ml : 700) }}"
            />
        </div>

        <div>
            <label class="block font-label-md text-label-md text-text-primary mb-1">{{ $isEdit ? 'Stok Saat Ini' : 'Stok Awal' }} <span class="text-status-danger">*</span></label>
            @if($isEdit)
                <p class="font-body-sm text-body-sm text-text-muted mb-1">Stok hanya berubah lewat transaksi Barang Masuk / Barang Keluar.</p>
            @endif
            <input
                name="stok"
                required
                @readonly($isEdit)
                min="0"
                class="w-full h-10 px-3 bg-canvas-bg rounded-lg font-tabular-data text-body-sm text-text-primary focus:outline-none border border-border-subtle/60"
                type="number"
                value="{{ old('stok', $barang->stok ?? 0) }}"
            />
        </div>

        <div>
            <label class="block font-label-md text-label-md text-text-primary mb-1">Par Level Minimum <span class="text-status-danger">*</span></label>
            <input
                name="stok_minimum"
                required
                min="0"
                class="w-full h-10 px-3 bg-canvas-bg rounded-lg font-tabular-data text-body-sm text-text-primary focus:outline-none border border-border-subtle/60"
                type="number"
                value="{{ old('stok_minimum', $barang->stok_minimum ?? 3) }}"
            />
        </div>

        <div>
            <label class="block font-label-md text-label-md text-text-primary mb-1">Lokasi Rak</label>
            <input
                name="lokasi"
                class="w-full h-10 px-3 bg-canvas-bg rounded-lg font-body-sm text-body-sm text-text-primary focus:outline-none border border-border-subtle/60"
                placeholder="Gudang Utama"
                type="text"
                value="{{ old('lokasi', $barang->lokasi ?? 'Gudang Utama') }}"
            />
        </div>
    </div>

    </section>

    <div class="pt-4 border-t border-border-subtle/60 flex items-center justify-end gap-space-sm">
        <a href="{{ route('kelola-barang.index') }}" class="px-4 py-2 rounded-lg bg-canvas-subtle hover:bg-canvas-bg font-label-md text-label-md text-text-secondary transition-colors border border-border-subtle/40">
            Batal
        </a>
        <button type="submit" class="inline-flex items-center gap-space-xs px-space-lg py-2 rounded-lg bg-sidebar-surface text-on-primary hover:bg-sidebar-base transition-colors font-label-md text-label-md font-semibold shadow-sm cursor-pointer">
            <span class="material-symbols-outlined text-body-md">check</span>
            {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Minuman' }}
        </button>
    </div>
</form>
