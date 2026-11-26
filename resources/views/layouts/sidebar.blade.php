<aside id="appSidebar" class="fixed left-0 top-0 h-full w-64 -translate-x-full md:translate-x-0 transition-transform duration-200 bg-[linear-gradient(180deg,#163b32_0%,#112d26_100%)] z-50 flex flex-col justify-between shadow-[0_18px_45px_rgba(15,23,42,0.18)] border-r border-emerald-900/50">
    <div class="flex flex-col flex-1 min-h-0">
        <!-- Logo & Branding -->
        <a href="{{ route('dashboard') }}" class="h-20 px-gutter flex items-center gap-space-sm bg-[rgba(10,25,22,0.34)] shrink-0 hover:opacity-100 transition-opacity border-b border-white/5">
            <span aria-hidden="true" class="h-10 w-10 shrink-0 rounded-2xl bg-[linear-gradient(135deg,#8ef0d4_0%,#d8fff2_100%)] text-emerald-900 flex items-center justify-center shadow-lg shadow-emerald-950/30">
                <span class="material-symbols-outlined text-space-lg">warehouse</span>
            </span>
            <div class="flex flex-col min-w-0">
                <span class="text-[17px] font-bold text-white leading-tight truncate">Smart WMS</span>
                <span class="text-[10px] font-semibold uppercase tracking-[0.18em] text-emerald-100/80 truncate">Warehouse F&B</span>
            </div>
        </a>

        <!-- Navigation Links -->
        <div class="flex-1 overflow-y-auto px-3 py-4">
            <div class="mb-3 px-2">
                <span class="text-[10px] font-semibold uppercase tracking-[0.18em] text-emerald-100/70">Operasional utama</span>
            </div>
            <nav class="flex flex-col gap-1.5" data-active-classes="bg-white/10 text-white font-label-md">
                <!-- Dashboard -->
                <a class="flex items-center gap-3 px-3 py-2.5 rounded-xl {{ request()->is('/') ? 'bg-white/10 text-white shadow-inner shadow-white/5' : 'text-emerald-100/80 hover:bg-white/8 hover:text-white' }} transition-colors" data-path="dashboard" href="{{ route('dashboard') }}">
                    <span class="material-symbols-outlined text-space-lg shrink-0">dashboard</span>
                    <span class="text-sm font-semibold truncate">Dashboard</span>
                </a>

                <!-- Stok Minuman (Active Page) -->
                <a aria-current="{{ request()->is('barang*') ? 'page' : 'false' }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition-colors {{ request()->is('barang*') ? 'bg-white/10 text-white shadow-inner shadow-white/5' : 'text-emerald-100/80 hover:bg-white/8 hover:text-white' }}" data-path="stok-minuman" href="{{ route('barang.index') }}">
                    <span class="material-symbols-outlined text-space-lg shrink-0">liquor</span>
                    <span class="text-sm font-semibold truncate">Stok Minuman</span>
                </a>

                <!-- Transaksi (Dropdown) -->
                <div class="flex flex-col gap-space-xs">
                    <a class="flex items-center justify-between px-3 py-2.5 rounded-xl {{ request()->is('transaksi*') ? 'bg-white/10 text-white shadow-inner shadow-white/5' : 'text-emerald-100/80 hover:bg-white/8 hover:text-white' }} transition-colors" data-path="transaksi" href="{{ route('transaksi.index') }}">
                        <div class="flex items-center gap-space-sm min-w-0">
                            <span class="material-symbols-outlined text-space-lg shrink-0">sync_alt</span>
                            <span class="text-sm font-semibold truncate">Transaksi</span>
                        </div>
                        <span class="material-symbols-outlined text-body-md text-emerald-100/80">expand_more</span>
                    </a>
                    <div class="pl-space-xl flex flex-col gap-space-xs">
                        <a class="flex items-center gap-space-xs py-space-xs px-space-sm rounded {{ request()->is('transaksi/masuk') ? 'text-on-primary bg-sidebar-active' : 'text-primary-fixed-dim hover:text-on-primary hover:bg-sidebar-active' }} transition-colors" data-path="barang-masuk" href="{{ route('transaksi.masuk.create') }}">
                            <span class="material-symbols-outlined text-body-sm">input</span>
                            <span class="font-body-sm text-body-sm truncate">Barang Masuk</span>
                        </a>
                        <a class="flex items-center gap-space-xs py-space-xs px-space-sm rounded {{ request()->is('transaksi/keluar') ? 'text-on-primary bg-sidebar-active' : 'text-primary-fixed-dim hover:text-on-primary hover:bg-sidebar-active' }} transition-colors" data-path="barang-keluar" href="{{ route('transaksi.keluar.create') }}">
                            <span class="material-symbols-outlined text-body-sm">output</span>
                            <span class="font-body-sm text-body-sm truncate">Barang Keluar</span>
                        </a>
                        <span class="flex items-center gap-space-xs py-space-xs px-space-sm rounded text-primary-fixed-dim/70 cursor-not-allowed" aria-disabled="true" title="Fitur transfer lokasi belum tersedia">
                            <span class="material-symbols-outlined text-body-sm">swap_horiz</span>
                            <span class="font-body-sm text-body-sm truncate">Transfer Lokasi (belum tersedia)</span>
                        </span>
                        <a class="flex items-center gap-space-xs py-space-xs px-space-sm rounded {{ request()->is('transaksi') ? 'text-on-primary bg-sidebar-active' : 'text-primary-fixed-dim hover:text-on-primary hover:bg-sidebar-active' }} transition-colors" data-path="riwayat-transaksi" href="{{ route('transaksi.index') }}">
                            <span class="material-symbols-outlined text-body-sm">history</span>
                            <span class="font-body-sm text-body-sm truncate">Riwayat Transaksi</span>
                        </a>
                    </div>
                </div>

                <!-- Resep Cocktail -->
                <a aria-current="{{ request()->is('resep*') ? 'page' : 'false' }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition-colors {{ request()->is('resep*') ? 'bg-white/10 text-white shadow-inner shadow-white/5' : 'text-emerald-100/80 hover:bg-white/8 hover:text-white' }}" data-path="resep-cocktail" href="{{ route('resep.index') }}">
                    <span class="material-symbols-outlined text-space-lg shrink-0">local_bar</span>
                    <span class="text-sm font-semibold truncate">Resep Cocktail</span>
                </a>

                <a aria-current="{{ request()->is('suppliers*') ? 'page' : 'false' }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition-colors {{ request()->is('suppliers*') ? 'bg-white/10 text-white shadow-inner shadow-white/5' : 'text-emerald-100/80 hover:bg-white/8 hover:text-white' }}" href="{{ route('suppliers.index') }}">
                    <span class="material-symbols-outlined text-space-lg shrink-0">local_shipping</span>
                    <span class="text-sm font-semibold truncate">Supplier</span>
                </a>

                <!-- Penjualan -->
                <a class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-emerald-100/80 hover:bg-white/8 hover:text-white transition-colors" data-path="penjualan" href="{{ route('transaksi.keluar.create') }}">
                    <span class="material-symbols-outlined text-space-lg shrink-0">point_of_sale</span>
                    <span class="text-sm font-semibold truncate">Penjualan</span>
                </a>

                <!-- Stock Opname -->
                <a aria-current="{{ request()->is('stock-opname*') ? 'page' : 'false' }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition-colors {{ request()->is('stock-opname*') ? 'bg-white/10 text-white shadow-inner shadow-white/5' : 'text-emerald-100/80 hover:bg-white/8 hover:text-white' }}" data-path="stock-opname" href="{{ route('stock-opname.index') }}">
                    <span class="material-symbols-outlined text-space-lg shrink-0">fact_check</span>
                    <span class="text-sm font-semibold truncate">Stock Opname</span>
                </a>

                <!-- Tata Kelola -->
                <div class="my-space-xs">
                    <div class="px-space-sm mb-space-xs">
                        <span class="font-label-sm text-label-sm text-primary-fixed-dim uppercase tracking-wider">Tata Kelola</span>
                    </div>
                </div>

                <!-- Laporan -->
                <a class="flex items-center gap-3 px-3 py-2.5 rounded-xl {{ request()->is('laporan*') ? 'bg-white/10 text-white shadow-inner shadow-white/5' : 'text-emerald-100/80 hover:bg-white/8 hover:text-white' }} transition-colors" data-path="laporan" href="{{ route('laporan.stok') }}">
                    <span class="material-symbols-outlined text-space-lg shrink-0">insights</span>
                    <span class="text-sm font-semibold truncate">Laporan</span>
                </a>

                <!-- Pengaturan -->
                <a aria-current="{{ request()->routeIs('settings.*') ? 'page' : 'false' }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition-colors {{ request()->routeIs('settings.*') ? 'bg-white/10 text-white shadow-inner shadow-white/5' : 'text-emerald-100/80 hover:bg-white/8 hover:text-white' }}" data-path="pengaturan" href="{{ route('settings.index') }}">
                    <span class="material-symbols-outlined text-space-lg shrink-0">settings</span>
                    <span class="text-sm font-semibold truncate">Pengaturan</span>
                </a>
            </nav>
        </div>
    </div>

    <!-- Bottom Warehouse Profile -->
    <div class="p-3 bg-[rgba(10,25,22,0.36)] shrink-0 border-t border-white/5">
        <div class="flex items-center gap-3 rounded-2xl bg-white/5 p-2.5 border border-white/8">
            <span class="material-symbols-outlined text-emerald-100 text-space-lg shrink-0">warehouse</span>
            <div class="flex flex-col min-w-0">
                <span class="text-xs font-semibold text-white truncate">{{ $warehouseSettings->warehouse_name }}</span>
                <span class="text-[11px] text-emerald-100/70 truncate">The Drink Inventory</span>
            </div>
        </div>
    </div>
</aside>
