@php
    $navBase = 'group flex items-center gap-3 rounded-2xl border border-transparent px-3 py-2.5 text-sm font-semibold transition-all';
    $navActive = 'bg-white/14 text-white shadow-lg shadow-cyan-950/20 ring-1 ring-white/10';
    $navIdle = 'text-cyan-50/75 hover:bg-white/10 hover:text-white';
    $items = [
        ['label' => 'Dashboard', 'icon' => 'dashboard', 'href' => route('dashboard'), 'active' => request()->is('/'), 'can' => null],
        ['label' => 'Periksa Stock', 'icon' => 'inventory_2', 'href' => route('barang.index'), 'active' => request()->is('barang*'), 'can' => null],
        ['label' => 'Kelola Barang', 'icon' => 'edit_note', 'href' => route('kelola-barang.index'), 'active' => request()->is('kelola-barang*'), 'can' => 'manage-master-data'],
        ['label' => 'Input Barang Masuk', 'icon' => 'move_to_inbox', 'href' => route('transaksi.masuk.create'), 'active' => request()->is('transaksi/masuk'), 'can' => 'record-stock-in'],
        ['label' => 'Barang Keluar', 'icon' => 'outbox', 'href' => route('transaksi.keluar.create'), 'active' => request()->is('transaksi/keluar'), 'can' => 'record-stock-out'],
        ['label' => 'Riwayat Transaksi', 'icon' => 'history', 'href' => route('transaksi.index'), 'active' => request()->is('transaksi') , 'can' => null],
        ['label' => 'Laporan', 'icon' => 'insights', 'href' => route('laporan.index'), 'active' => request()->is('laporan*'), 'can' => 'access-laporan'],
        ['label' => 'Kelola Pengguna', 'icon' => 'group', 'href' => route('pengguna.index'), 'active' => request()->is('pengguna*'), 'can' => 'manage-users'],
    ];
@endphp
<aside id="appSidebar" class="app-sidebar fixed left-0 top-0 z-50 flex h-full -translate-x-full flex-col justify-between border-r border-cyan-400/20 bg-[linear-gradient(165deg,#082f49_0%,#0c4a6e_55%,#0f766e_100%)] shadow-[0_18px_55px_rgba(8,47,73,0.32)] md:translate-x-0">
    <div class="flex flex-col flex-1 min-h-0">
        <a href="{{ route('dashboard') }}" class="brand-link flex h-20 shrink-0 items-center border-b border-white/10 px-5">
            <x-logo inverse />
        </a>

        <div class="flex-1 overflow-y-auto px-3 py-4">
            <p class="nav-label mb-3 px-2 text-[10px] font-semibold uppercase tracking-[0.18em] text-slate-400">Menu</p>
            <nav class="flex flex-col gap-1.5" aria-label="Navigasi utama">
                @foreach($items as $item)
                    @if($item['can'] === null)
                        <a href="{{ $item['href'] }}" title="{{ $item['label'] }}" aria-current="{{ $item['active'] ? 'page' : 'false' }}" class="{{ $navBase }} {{ $item['active'] ? $navActive : $navIdle }}">
                            <span class="material-symbols-outlined shrink-0">{{ $item['icon'] }}</span>
                            <span class="nav-label truncate">{{ $item['label'] }}</span>
                        </a>
                    @else
                        @can($item['can'])
                            <a href="{{ $item['href'] }}" title="{{ $item['label'] }}" aria-current="{{ $item['active'] ? 'page' : 'false' }}" class="{{ $navBase }} {{ $item['active'] ? $navActive : $navIdle }}">
                                <span class="material-symbols-outlined shrink-0">{{ $item['icon'] }}</span>
                                <span class="nav-label truncate">{{ $item['label'] }}</span>
                            </a>
                        @endcan
                    @endif
                @endforeach
            </nav>
        </div>
    </div>

</aside>
