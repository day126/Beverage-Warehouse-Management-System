@extends('layouts.app')

@section('title', 'Dashboard | BevWMS')

@section('content')
<div class="w-full space-y-6 px-4 py-5 md:px-6 md:py-7">
    <div class="flex flex-wrap items-center justify-between gap-4 rounded-3xl border border-cyan-100 bg-gradient-to-r from-white via-cyan-50/60 to-sky-50 p-5 shadow-[0_14px_40px_rgba(8,145,178,0.08)] md:p-6">
      <div>
        <div class="mb-2 inline-flex items-center gap-2 rounded-full border border-cyan-200 bg-white/80 px-3 py-1 text-[11px] font-bold uppercase tracking-[0.18em] text-cyan-700">
            <span class="h-2 w-2 rounded-full bg-emerald-400 ring-4 ring-emerald-100"></span>
            Operasional Aktif
        </div>
        <h1 class="text-3xl font-extrabold tracking-tight text-slate-900">Dashboard</h1>
        <p class="mt-1 max-w-2xl text-sm leading-6 text-slate-500">Pantau stok, transaksi, dan performa gudang minuman Anda dalam satu tampilan yang terpusat.</p>
      </div>
      <div class="flex flex-wrap gap-2">
        @can('record-stock-in')
            <a href="{{ route('transaksi.masuk.create') }}" class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-bold text-slate-700 shadow-sm hover:border-cyan-300 hover:bg-cyan-50 hover:text-cyan-800"><span class="material-symbols-outlined text-lg">input</span>Barang Masuk</a>
        @endcan
        @can('record-stock-out')
            <a href="{{ route('transaksi.keluar.create') }}" class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-r from-sky-600 to-cyan-500 px-4 py-2.5 text-sm font-bold text-white shadow-lg shadow-cyan-600/20 hover:-translate-y-0.5"><span class="material-symbols-outlined text-lg">output</span>Barang Keluar</a>
        @endcan
      </div>
    </div>

    @php
        $transaksiHariIni = \App\Models\TransaksiStok::whereDate('tanggal', today())->count();
        $statCards = [
            ['label' => 'Total Botol', 'value' => number_format($totalBotol, 0, ',', '.'), 'note' => $totalBarang.' SKU &bull; '.number_format($totalVolume, 0, ',', '.').' ml', 'icon' => 'liquor', 'tone' => 'bg-blue-50 text-blue-600'],
            ['label' => 'Stok Menipis', 'value' => $stokMenipis, 'note' => $stokKritis.' kritis', 'icon' => 'warning', 'tone' => 'bg-red-50 text-red-600'],
            ['label' => 'Transaksi Hari Ini', 'value' => number_format($transaksiHariIni, 0, ',', '.'), 'note' => 'masuk &amp; keluar', 'icon' => 'today', 'tone' => 'bg-violet-50 text-violet-600'],
            ['label' => 'Masuk Bulan Ini', 'value' => number_format($masukBulanIni, 0, ',', '.'), 'note' => 'botol, termasuk pembatalan', 'icon' => 'move_to_inbox', 'tone' => 'bg-emerald-50 text-emerald-600'],
            ['label' => 'Total Barang Masuk', 'value' => number_format($totalBarangMasuk, 0, ',', '.'), 'note' => 'botol, termasuk pembatalan', 'icon' => 'download', 'tone' => 'bg-emerald-50 text-emerald-600'],
            ['label' => 'Keluar Bulan Ini', 'value' => number_format($keluarBulanIni, 0, ',', '.'), 'note' => 'botol, termasuk pembatalan', 'icon' => 'outbox', 'tone' => 'bg-amber-50 text-amber-600'],
            ['label' => 'Total Barang Keluar', 'value' => number_format($totalBarangKeluar, 0, ',', '.'), 'note' => 'botol, termasuk pembatalan', 'icon' => 'upload', 'tone' => 'bg-amber-50 text-amber-600'],
        ];
    @endphp
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
        @foreach($statCards as $card)
            <div class="group flex items-center gap-4 rounded-2xl border border-slate-200/80 bg-white p-5 shadow-[0_8px_24px_rgba(15,23,42,0.05)] transition hover:-translate-y-1 hover:border-cyan-200 hover:shadow-[0_16px_36px_rgba(8,145,178,0.12)]">
                <span class="flex h-13 w-13 shrink-0 items-center justify-center rounded-2xl {{ $card['tone'] }} ring-4 ring-slate-50 transition group-hover:scale-105">
                    <span class="material-symbols-outlined">{{ $card['icon'] }}</span>
                </span>
                <div class="min-w-0">
                    <p class="text-sm font-medium text-slate-500">{{ $card['label'] }}</p>
                    <p class="text-2xl font-bold text-slate-900 leading-tight">{{ $card['value'] }}</p>
                    <p class="text-xs text-slate-500 truncate">{!! $card['note'] !!}</p>
                </div>
            </div>
        @endforeach
    </div>
    <div class="grid grid-cols-1 xl:grid-cols-3 gap-space-md">
        <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-[0_10px_30px_rgba(15,23,42,0.05)] xl:col-span-2">
            <div class="flex items-center justify-between border-b border-slate-100 bg-gradient-to-r from-slate-50 to-cyan-50/60 p-5">
                <h2 class="font-headline-md text-headline-md text-text-primary">Grafik Barang Masuk vs Keluar (7 Hari)</h2>
                <div class="flex items-center gap-space-sm font-body-sm text-body-sm text-text-secondary">
                    <span class="inline-flex items-center gap-1"><span style="display:inline-block;width:10px;height:10px;border-radius:2px;background:#0077b6"></span>Masuk</span>
                    <span class="inline-flex items-center gap-1"><span style="display:inline-block;width:10px;height:10px;border-radius:2px;background:#03045e"></span>Keluar</span>
                </div>
            </div>
            <div class="p-space-md">
                <div style="display:flex;align-items:flex-end;gap:12px;height:200px;border-bottom:1px solid #e2e8f0">
                    @foreach($grafikHarian as $g)
                        <div style="flex:1;display:flex;flex-direction:column;align-items:center;justify-content:flex-end;height:100%">
                            <div style="display:flex;align-items:flex-end;gap:4px;height:100%;width:100%;justify-content:center">
                                <div title="Masuk {{ $g['masuk'] }}" style="width:40%;max-width:28px;background:#0077b6;border-radius:3px 3px 0 0;transform-origin:bottom;animation:bar-grow 700ms ease both;height:{{ $g['masuk'] / $grafikMax * 100 }}%;min-height:{{ $g['masuk'] > 0 ? 2 : 0 }}px"></div>
                                <div title="Keluar {{ $g['keluar'] }}" style="width:40%;max-width:28px;background:#03045e;border-radius:3px 3px 0 0;transform-origin:bottom;animation:bar-grow 700ms ease both;height:{{ $g['keluar'] / $grafikMax * 100 }}%;min-height:{{ $g['keluar'] > 0 ? 2 : 0 }}px"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
                <div style="display:flex;gap:12px;margin-top:6px">
                    @foreach($grafikHarian as $g)
                        <div style="flex:1;text-align:center" class="font-body-sm text-body-sm text-text-muted">
                            <div>{{ $g['label'] }}</div>
                            <div class="font-tabular-data">+{{ $g['masuk'] }} / -{{ $g['keluar'] }}</div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-[0_10px_30px_rgba(15,23,42,0.05)]">
            <div class="border-b border-slate-100 bg-gradient-to-r from-slate-50 to-cyan-50/60 p-5">
                <h2 class="font-headline-md text-headline-md text-text-primary">Kondisi Stok</h2>
            </div>
            @php
                $warna = ['Aman' => '#00b4d8', 'Menipis' => '#f59e0b', 'Kritis' => '#dc2626'];
                $totalStatus = max(1, array_sum($statusStok));
                $acc = 0;
                $segmen = [];
                foreach ($statusStok as $nama => $jml) {
                    $segmen[] = $warna[$nama].' '.($acc / $totalStatus * 100).'% '.(($acc + $jml) / $totalStatus * 100).'%';
                    $acc += $jml;
                }
            @endphp
            <div class="p-space-md flex flex-col items-center gap-space-md">
                <div style="width:160px;height:160px;border-radius:50%;background:{{ array_sum($statusStok) > 0 ? 'conic-gradient('.implode(',', $segmen).')' : '#e2e8f0' }};display:flex;align-items:center;justify-content:center">
                    <div style="width:100px;height:100px;border-radius:50%;background:#fff;display:flex;flex-direction:column;align-items:center;justify-content:center">
                        <span class="font-metric-stat text-text-primary" style="font-size:24px;font-weight:700">{{ array_sum($statusStok) }}</span>
                        <span class="font-body-sm text-body-sm text-text-muted">SKU</span>
                    </div>
                </div>
                <div class="w-full space-y-1">
                    @foreach($statusStok as $nama => $jml)
                        <div class="flex justify-between font-body-sm text-body-sm">
                            <span class="inline-flex items-center gap-2"><span style="display:inline-block;width:10px;height:10px;border-radius:50%;background:{{ $warna[$nama] }}"></span>{{ $nama }}</span>
                            <span class="font-tabular-data font-semibold">{{ $jml }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-[0_10px_30px_rgba(15,23,42,0.05)]">
        <div class="border-b border-slate-100 bg-gradient-to-r from-slate-50 to-cyan-50/60 p-5">
            <h2 class="font-headline-md text-headline-md text-text-primary">Top 5 Barang Keluar Bulan Ini</h2>
        </div>
        <div class="p-space-md space-y-space-sm">
            @php $maxTop = max(1, (int) $topKeluar->max('total')); @endphp
            @forelse($topKeluar as $row)
                <div>
                    <div class="flex justify-between font-body-sm text-body-sm">
                        <span class="text-text-secondary truncate">{{ $row->barang->nama_barang ?? 'Minuman' }}</span>
                        <span class="font-tabular-data font-semibold">{{ $row->total }} btl</span>
                    </div>
                    <div class="bg-canvas-subtle h-2 rounded-full overflow-hidden mt-1">
                        <div style="width:{{ $row->total / $maxTop * 100 }}%;background:#03045e;height:100%;border-radius:9999px"></div>
                    </div>
                </div>
            @empty
                <p class="text-text-muted text-center">Belum ada barang keluar bulan ini.</p>
            @endforelse
        </div>
    </div>
    <div class="grid grid-cols-1 xl:grid-cols-3 gap-space-md">
        <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-[0_10px_30px_rgba(15,23,42,0.05)] xl:col-span-2">
            <div class="flex items-center justify-between border-b border-slate-100 bg-gradient-to-r from-slate-50 to-cyan-50/60 p-5">
                <h2 class="font-headline-md text-headline-md text-text-primary">Transaksi Terakhir</h2>
                <a href="{{ route('transaksi.index') }}" class="font-label-md text-label-md text-secondary">Lihat semua</a>
            </div>
            <div class="divide-y divide-border-subtle/40">
                @forelse($transaksiTerakhir as $t)
                    <div class="p-space-md flex items-center justify-between gap-space-sm">
                        <div class="min-w-0">
                            <span class="block font-semibold text-text-primary truncate">{{ $t->barang->nama_barang ?? 'Minuman' }}</span>
                            <span class="block font-body-sm text-body-sm text-text-muted">{{ \Carbon\Carbon::parse($t->tanggal)->format('d M Y') }} • {{ $t->user->name ?? '-' }}</span>
                        </div>
                        <span class="font-tabular-data font-bold whitespace-nowrap {{ $t->jenis === 'masuk' ? 'text-secondary' : 'text-status-warning' }}">{{ $t->jenis === 'masuk' ? '+' : '-' }}{{ $t->jumlah }} btl</span>
                    </div>
                @empty
                    <div class="p-space-md text-center text-text-muted">Belum ada transaksi.</div>
                @endforelse
            </div>
        </div>

        <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-[0_10px_30px_rgba(15,23,42,0.05)]">
            <div class="border-b border-slate-100 bg-gradient-to-r from-slate-50 to-cyan-50/60 p-5">
                <h2 class="font-headline-md text-headline-md text-text-primary">Stok per Lokasi</h2>
            </div>
            <div class="p-space-md space-y-space-sm">
                @forelse($stokPerLokasi as $lokasi)
                    @php $persen = $totalBotol > 0 ? round($lokasi['jumlah'] / $totalBotol * 100) : 0; @endphp
                    <div>
                        <div class="flex justify-between font-body-sm text-body-sm">
                            <span class="text-text-secondary truncate">{{ $lokasi['lokasi'] }}</span>
                            <span class="font-tabular-data font-semibold">{{ $lokasi['jumlah'] }} btl ({{ $persen }}%)</span>
                        </div>
                        <div class="bg-canvas-subtle h-1.5 rounded-full overflow-hidden mt-1">
                            <div class="bg-secondary h-full rounded-full" style="width: {{ $persen }}%"></div>
                        </div>
                    </div>
                @empty
                    <p class="text-text-muted text-center">Belum ada data stok.</p>
                @endforelse
            </div>
        </div>
    </div>

    <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-[0_10px_30px_rgba(15,23,42,0.05)]">
        <div class="flex items-center justify-between border-b border-slate-100 bg-gradient-to-r from-slate-50 to-cyan-50/60 p-5">
            <h2 class="font-headline-md text-headline-md text-text-primary">Stok Minuman Menipis</h2>
            <a href="{{ route('barang.index', ['status' => 'butuh-restock']) }}" class="font-label-md text-label-md text-secondary">Lihat semua</a>
        </div>
        <div class="divide-y divide-border-subtle/40">
            @forelse($barangPerluRestock as $item)
                <div class="p-space-md flex items-center justify-between gap-space-sm">
                    <div class="min-w-0">
                        <span class="block font-semibold text-text-primary truncate">{{ $item->nama_barang }}</span>
                        <span class="block font-body-sm text-body-sm text-text-muted">{{ $item->lokasi ?: 'Belum ditentukan' }} • minimum {{ $item->stok_minimum }}</span>
                    </div>
                    <span class="font-tabular-data font-bold text-status-danger whitespace-nowrap">{{ $item->stok }} btl</span>
                </div>
            @empty
                <div class="p-space-md text-center text-text-muted">Semua stok aman.</div>
            @endforelse
        </div>
    </div>
</div>
@endsection
