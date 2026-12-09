@php
    $pageTitles = [
        'dashboard' => 'Dashboard',
        'barang' => 'Periksa Stock',
        'kelola-barang' => 'Kelola Barang',
        'transaksi' => 'Riwayat Transaksi',
        'transaksi/masuk' => 'Input Barang Masuk',
        'transaksi/keluar' => 'Barang Keluar',
        'laporan' => 'Laporan',
        'pengguna' => 'Kelola Pengguna',
    ];
    $segments = request()->segments();
    $firstSegment = $segments[0] ?? 'dashboard';
    $pathKey = implode('/', array_slice($segments, 0, 2));
    $currentTitle = $pageTitles[$pathKey] ?? $pageTitles[$firstSegment] ?? 'BevWMS';
    $parentTitle = $pageTitles[$firstSegment] ?? null;
@endphp
<header class="app-header fixed top-0 right-0 z-40 flex h-18 items-center justify-between gap-3 border-b border-cyan-200/20 px-3 shadow-[0_8px_30px_rgba(2,132,199,0.12)] backdrop-blur-xl md:px-6">
    <div class="flex items-center gap-3 min-w-0">
        <button id="sidebarToggle" class="inline-flex md:hidden h-10 w-10 items-center justify-center rounded-lg text-slate-600 hover:bg-slate-100" type="button" aria-label="Buka menu navigasi" aria-expanded="false">
            <span class="material-symbols-outlined">menu</span>
        </button>
        <button id="sidebarCollapse" class="hidden md:inline-flex h-10 w-10 items-center justify-center rounded-lg text-slate-600 hover:bg-slate-100" type="button" aria-label="Ciutkan sidebar">
            <span class="material-symbols-outlined">menu_open</span>
        </button>
        <div class="min-w-0">
            <h1 class="text-base md:text-lg font-bold text-slate-900 leading-tight truncate">{{ $currentTitle }}</h1>
            <nav aria-label="Breadcrumb" class="hidden sm:flex items-center gap-1 text-xs text-slate-500">
                <a href="{{ route('dashboard') }}" class="hover:text-blue-600">Beranda</a>
                @if($firstSegment !== 'dashboard')
                    <span class="material-symbols-outlined text-sm">chevron_right</span>
                    <span class="{{ $parentTitle === $currentTitle ? 'text-slate-700 font-medium' : '' }}">{{ $parentTitle ?? $currentTitle }}</span>
                    @if($parentTitle && $parentTitle !== $currentTitle)
                        <span class="material-symbols-outlined text-sm">chevron_right</span>
                        <span class="text-slate-700 font-medium">{{ $currentTitle }}</span>
                    @endif
                @endif
            </nav>
        </div>
    </div>

    <div class="flex items-center gap-2 md:gap-3 shrink-0">
        <form action="{{ route('barang.index') }}" method="GET" role="search" aria-label="Cari inventaris" class="relative hidden lg:block">
            <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-base text-slate-400">search</span>
            <input id="globalTopSearch" name="search" value="{{ request('search') }}" class="h-10 w-72 rounded-xl border border-white/20 bg-white/10 pl-9 pr-3 text-sm text-white placeholder:text-cyan-100/70 focus:border-cyan-300 focus:bg-white/15 focus:outline-none focus:ring-4 focus:ring-cyan-400/10" placeholder="Cari minuman atau SKU..." type="search"/>
        </form>

        <div class="relative" id="userMenu">
            <button type="button" id="userMenuButton" aria-haspopup="true" aria-expanded="false" class="flex items-center gap-2 rounded-2xl border border-white/15 bg-white/10 px-2 py-1.5 hover:bg-white/15">
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-gradient-to-br from-cyan-400 to-sky-600 text-sm font-bold text-white shadow-lg shadow-cyan-950/20">{{ strtoupper(mb_substr(Auth::user()->name, 0, 1)) }}</span>
                <span class="hidden sm:flex flex-col text-left leading-tight">
                    <span class="text-sm font-semibold text-slate-800">{{ Auth::user()->name }}</span>
                    <span class="text-[11px] text-slate-500">{{ Auth::user()->role_label }}</span>
                </span>
                <span class="material-symbols-outlined text-slate-500 text-base">expand_more</span>
            </button>
            <div id="userMenuPanel" class="hidden absolute right-0 mt-2 w-56 rounded-xl border border-slate-200 bg-white shadow-xl py-2">
                <div class="px-4 pb-2 mb-1 border-b border-slate-100">
                    <p class="text-sm font-semibold text-slate-800 truncate">{{ Auth::user()->name }}</p>
                    <p class="text-xs text-slate-500">{{ Auth::user()->role_label }}</p>
                </div>
                <form action="{{ route('logout') }}" method="POST" class="m-0">
                    @csrf
                    <button type="submit" class="w-full flex items-center gap-2 px-4 py-2 text-sm text-rose-600 hover:bg-rose-50">
                        <span class="material-symbols-outlined text-base">logout</span> Logout
                    </button>
                </form>
            </div>
        </div>
    </div>
</header>
