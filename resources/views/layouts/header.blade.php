<header class="fixed top-0 left-0 md:left-64 right-0 h-20 bg-white/80 backdrop-blur-xl shadow-[0_12px_28px_rgba(15,23,42,0.06)] border-b border-slate-200/80 z-40 flex items-center justify-between px-3 md:px-6">
    <!-- Left: Date & Quick Search -->
    <div class="flex items-center gap-2 md:gap-gutter flex-1 max-w-xl min-w-0">
        <button id="sidebarToggle" class="inline-flex md:hidden h-10 w-10 items-center justify-center rounded-xl text-slate-600 hover:bg-slate-100" type="button" aria-label="Buka menu navigasi" aria-expanded="false">
            <span class="material-symbols-outlined text-headline-md">menu</span>
        </button>
        <div class="hidden sm:flex items-center gap-2 rounded-full border border-slate-200 bg-slate-50/90 px-3 py-1.5 text-slate-600 shadow-sm shrink-0">
            <span class="material-symbols-outlined text-base text-emerald-700">calendar_today</span>
            <span class="text-xs font-semibold whitespace-nowrap">
                @php
                    $indonesianDays = ['Sunday' => 'Minggu', 'Monday' => 'Senin', 'Tuesday' => 'Selasa', 'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu'];
                    $indonesianMonths = ['January' => 'Januari', 'February' => 'Februari', 'March' => 'Maret', 'April' => 'April', 'May' => 'Mei', 'June' => 'Juni', 'July' => 'Juli', 'August' => 'Agustus', 'September' => 'September', 'October' => 'Oktober', 'November' => 'November', 'December' => 'Desember'];
                    $now = now();
                    $dayName = $indonesianDays[$now->format('l')] ?? $now->format('l');
                    $monthName = $indonesianMonths[$now->format('F')] ?? $now->format('F');
                    $formattedDate = $dayName . ', ' . $now->format('j') . ' ' . $monthName . ' ' . $now->format('Y');
                @endphp
                {{ $formattedDate }}
            </span>
        </div>
        <form action="{{ route('barang.index') }}" method="GET" role="search" aria-label="Cari inventaris" class="relative w-full max-w-md hidden sm:block">
            <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-base text-slate-400">search</span>
            <input
                id="globalTopSearch"
                name="search"
                value="{{ request('search') }}"
                class="w-full h-11 pl-10 pr-3 rounded-xl border border-slate-200 bg-slate-50/80 text-sm text-slate-800 placeholder:text-slate-400 focus:border-emerald-400 focus:bg-white focus:outline-none shadow-sm"
                placeholder="Cari barang di inventaris..."
                type="search"
            />
        </form>
    </div>

    <!-- Right: Notifications & Profile -->
    <div class="flex items-center gap-2 md:gap-3 shrink-0">
        <!-- Notification button -->
        <button class="relative flex h-10 w-10 cursor-not-allowed items-center justify-center rounded-xl border border-slate-200 bg-slate-50 text-slate-400 shadow-sm" type="button" title="Notifikasi stok belum tersedia" aria-label="Notifikasi stok belum tersedia" disabled>
            <span class="material-symbols-outlined text-lg">notifications</span>
        </button>

        <!-- Profile badge -->
        <div class="flex items-center gap-3 rounded-full border border-slate-200 bg-white/80 px-2 py-1.5 shadow-sm">
            <div class="text-right hidden sm:flex flex-col">
                <span class="text-sm font-semibold text-slate-800 leading-snug">
                    {{ Auth::check() ? Auth::user()->name : 'Adi Putra' }}
                </span>
                <span class="text-[11px] text-slate-500 leading-tight">Akun aktif</span>
            </div>
            <span aria-label="Avatar {{ Auth::user()->name }}" class="w-9 h-9 rounded-full bg-[linear-gradient(135deg,#163b32_0%,#2ca78d_100%)] text-white flex items-center justify-center text-sm font-bold shadow-md shadow-emerald-950/15">
                {{ strtoupper(mb_substr(Auth::user()->name, 0, 1)) }}
            </span>
            @if(Auth::check())
                <form action="{{ route('logout') }}" method="POST" class="inline m-0">
                    @csrf
                    <button type="submit" title="Logout" class="flex h-8 w-8 items-center justify-center rounded-lg text-slate-500 hover:bg-rose-50 hover:text-rose-600 transition-colors">
                        <span class="material-symbols-outlined text-body-md">logout</span>
                    </button>
                </form>
            @endif
        </div>
    </div>
</header>
