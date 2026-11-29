@extends('layouts.app')

@section('title', 'Laporan Transaksi Bulanan | Smart WMS Minuman & Bar ERP')

@section('content')
<div class="w-full px-margin py-margin">
    <div class="flex flex-col w-full">
        <!-- Header -->
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-space-md mb-margin">
            <div>
                <div class="flex items-center gap-space-xs">
                    <span class="px-space-xs py-0.5 rounded bg-primary-fixed text-on-primary-fixed font-label-sm text-label-sm uppercase tracking-wide">LAPORAN BULANAN</span>
                    <span class="font-body-sm text-body-sm text-text-muted">Audit Mutasi Inventaris</span>
                </div>
                <h1 class="font-headline-xl text-headline-xl text-text-primary mt-1 tracking-tight">Laporan Mutasi Transaksi</h1>
                <p class="font-body-md text-body-md text-text-secondary mt-0.5">Analisis arus barang masuk dari supplier dan pengeluaran minuman ke station bar per periode.</p>
            </div>
            <div class="flex items-center gap-space-sm">
                <a href="{{ route('laporan.csv.bulan', ['bulan' => request('bulan', date('m')), 'tahun' => request('tahun', date('Y'))]) }}" class="inline-flex items-center gap-space-xs px-4 py-2 rounded-lg bg-canvas-subtle hover:bg-canvas-bg text-text-secondary font-label-md text-label-md transition-colors border border-border-subtle/50 cursor-pointer">
                    <span class="material-symbols-outlined text-body-md text-secondary">file_download</span>
                    Unduh CSV
                </a>
                <a href="{{ route('laporan.pdf.transaksi', ['bulan' => request('bulan'), 'tahun' => request('tahun'), 'jenis' => request('jenis')]) }}" target="_blank" class="inline-flex items-center gap-space-xs px-4 py-2 rounded-lg bg-canvas-subtle hover:bg-canvas-bg text-text-secondary font-label-md text-label-md transition-colors border border-border-subtle/50 cursor-pointer">
                    <span class="material-symbols-outlined text-body-md">print</span>
                    Cetak PDF
                </a>
            </div>
        </div>

        <!-- Filter Form -->
        <div class="bg-card-surface rounded-xl p-space-md shadow-sm mb-margin border border-border-subtle/50">
            <form action="/laporan/transaksi" method="GET" class="grid grid-cols-1 sm:grid-cols-4 gap-space-sm items-end">
                <div>
                    <label class="block font-label-sm text-label-sm text-text-muted uppercase mb-1">Bulan</label>
                    <select name="bulan" class="w-full h-10 px-3 bg-canvas-bg rounded-lg font-body-sm text-body-sm text-text-primary focus:outline-none border border-border-subtle/50">
                        @for($m = 1; $m <= 12; $m++)
                            @php $val = str_pad($m, 2, '0', STR_PAD_LEFT); @endphp
                            <option value="{{ $val }}" {{ request('bulan', date('m')) == $val ? 'selected' : '' }}>
                                {{ DateTime::createFromFormat('!m', $m)->format('F') }}
                            </option>
                        @endfor
                    </select>
                </div>

                <div>
                    <label class="block font-label-sm text-label-sm text-text-muted uppercase mb-1">Tahun</label>
                    <select name="tahun" class="w-full h-10 px-3 bg-canvas-bg rounded-lg font-body-sm text-body-sm text-text-primary focus:outline-none border border-border-subtle/50">
                        @for($y = date('Y') - 2; $y <= date('Y') + 1; $y++)
                            <option value="{{ $y }}" {{ request('tahun', date('Y')) == $y ? 'selected' : '' }}>{{ $y }}</option>
                        @endfor
                    </select>
                </div>

                <div>
                    <label class="block font-label-sm text-label-sm text-text-muted uppercase mb-1">Jenis Transaksi</label>
                    <select name="jenis" class="w-full h-10 px-3 bg-canvas-bg rounded-lg font-body-sm text-body-sm text-text-primary focus:outline-none border border-border-subtle/50">
                        <option value="">Semua Jenis</option>
                        <option value="masuk" {{ request('jenis') == 'masuk' ? 'selected' : '' }}>Barang Masuk</option>
                        <option value="keluar" {{ request('jenis') == 'keluar' ? 'selected' : '' }}>Barang Keluar</option>
                    </select>
                </div>

                <div class="flex gap-2">
                    <button type="submit" class="flex-1 h-10 rounded-lg bg-sidebar-surface text-on-primary font-label-md text-label-md hover:bg-sidebar-base transition-colors shadow-sm cursor-pointer">
                        Terapkan Filter
                    </button>
                    <a href="/laporan/transaksi" class="px-3 h-10 rounded-lg bg-canvas-subtle hover:bg-canvas-bg text-text-secondary flex items-center justify-center border border-border-subtle/50" title="Reset">
                        <span class="material-symbols-outlined text-body-lg">refresh</span>
                    </a>
                </div>
            </form>
        </div>

        <!-- Metrics Banner -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-gutter mb-margin">
            <div class="bg-card-surface rounded-xl p-space-md shadow-sm border border-border-subtle/50">
                <span class="font-label-sm text-label-sm text-text-muted uppercase tracking-wider">Total Frekuensi Mutasi</span>
                <div class="font-metric-stat text-metric-stat text-text-primary mt-1">{{ $totalTransaksi }} kali</div>
                <span class="font-body-sm text-body-sm text-text-secondary">Periode Terpilih</span>
            </div>
            <div class="bg-card-surface rounded-xl p-space-md shadow-sm border border-border-subtle/50">
                <span class="font-label-sm text-label-sm text-text-muted uppercase tracking-wider">Total Masuk (Receiving)</span>
                <div class="font-metric-stat text-metric-stat text-secondary mt-1">+{{ $totalMasuk }} btl</div>
                <span class="font-body-sm text-body-sm text-status-safe">Pasokan dari Supplier</span>
            </div>
            <div class="bg-card-surface rounded-xl p-space-md shadow-sm border border-border-subtle/50">
                <span class="font-label-sm text-label-sm text-text-muted uppercase tracking-wider">Total Keluar (Bar Issue)</span>
                <div class="font-metric-stat text-metric-stat text-status-warning mt-1">-{{ $totalKeluar }} btl</div>
                <span class="font-body-sm text-body-sm text-text-secondary">Alokasi ke Station Bar</span>
            </div>
        </div>

        <!-- Transaksi Detail Table -->
        <div class="bg-card-surface rounded-xl shadow-sm border border-border-subtle/50 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse min-w-[900px]">
                    <thead>
                        <tr class="bg-canvas-subtle text-text-muted font-label-sm text-label-sm uppercase tracking-wider border-b border-border-subtle/50">
                            <th class="py-3 px-space-md font-semibold">Tanggal</th>
                            <th class="py-3 px-3 font-semibold">Minuman</th>
                            <th class="py-3 px-3 font-semibold text-center">Jenis</th>
                            <th class="py-3 px-3 font-semibold text-right">Volume Mutasi</th>
                            <th class="py-3 px-3 font-semibold">Pihak / Station</th>
                            <th class="py-3 px-3 font-semibold">Referensi</th>
                            <th class="py-3 px-space-md font-semibold">Keterangan</th>
                        </tr>
                    </thead>
                    <tbody class="font-body-md text-body-md divide-y divide-border-subtle/40 text-text-primary">
                        @forelse($transaksis as $tr)
                            <tr class="hover:bg-canvas-bg transition-colors">
                                <td class="py-3 px-space-md font-tabular-data text-text-secondary whitespace-nowrap">
                                    {{ \Carbon\Carbon::parse($tr->tanggal)->format('d M Y') }}
                                </td>
                                <td class="py-3 px-3 font-semibold">
                                    {{ $tr->barang->nama_barang ?? '-' }}
                                </td>
                                <td class="py-3 px-3 text-center">
                                    @if($tr->jenis === 'masuk')
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-status-safe-bg text-secondary font-label-sm text-label-sm">Masuk</span>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-status-warning-bg text-status-warning font-label-sm text-label-sm">Keluar</span>
                                    @endif
                                </td>
                                <td class="py-3 px-3 text-right font-tabular-data font-bold {{ $tr->jenis === 'masuk' ? 'text-secondary' : 'text-status-warning' }}">
                                    {{ $tr->jenis === 'masuk' ? '+' : '-' }}{{ $tr->jumlah }} btl
                                </td>
                                <td class="py-3 px-3 text-text-secondary">
                                    {{ $tr->supplier?->name ?? $tr->divisi ?? '-' }}
                                </td>
                                <td class="py-3 px-3 font-tabular-data text-text-muted">
                                    {{ $tr->referensi ?? '-' }}
                                </td>
                                <td class="py-3 px-space-md text-text-secondary">
                                    {{ $tr->keterangan ?? '-' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-8 text-center text-text-muted">
                                    Tidak ada catatan transaksi pada periode yang dipilih.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($transaksis->hasPages())
                <div class="border-t border-border-subtle p-space-md">
                    {{ $transaksis->links() }}
                </div>
            @endif
        </div>
    </div>
</div>
@endsection