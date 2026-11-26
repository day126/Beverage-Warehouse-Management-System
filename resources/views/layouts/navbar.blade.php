<nav class="navbar navbar-expand-lg navbar-dark bg-dark shadow-sm">
    <div class="container">

        <!-- BRAND -->
        <a class="navbar-brand d-flex align-items-center gap-2" href="/">
            <div class="fs-3">📦</div>

            <div>
                <div class="fw-bold">
                    Warehouse F&B
                </div>

                <small class="text-white-50">
                    Sistem Informasi Gudang
                </small>
            </div>
        </a>

        <!-- TOGGLE MOBILE -->
        <button
            class="navbar-toggler"
            type="button"
            data-bs-toggle="collapse"
            data-bs-target="#navbarMenu"
        >
            <span class="navbar-toggler-icon"></span>
        </button>

        <!-- MENU -->
        <div class="collapse navbar-collapse" id="navbarMenu">

            <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-1">

                <!-- DASHBOARD -->
                <li class="nav-item">
                    <a
                        href="/"
                        class="nav-link {{ request()->is('/') ? 'active fw-semibold' : '' }}"
                    >
                        🏠 Dashboard
                    </a>
                </li>

                <!-- BARANG -->
                <li class="nav-item">
                    <a
                        href="/barang"
                        class="nav-link {{ request()->is('barang*') ? 'active fw-semibold' : '' }}"
                    >
                        📦 Data Barang
                    </a>
                </li>

                <!-- TRANSAKSI -->
                <li class="nav-item">
                    <a
                        href="/transaksi"
                        class="nav-link {{ request()->is('transaksi*') ? 'active fw-semibold' : '' }}"
                    >
                        🔄 Transaksi
                    </a>
                </li>

                <!-- MONITORING -->
                <li class="nav-item">
                    <a
                        href="/monitoring-stok"
                        class="nav-link {{ request()->is('monitoring-stok') ? 'active fw-semibold' : '' }}"
                    >
                        📊 Monitoring
                    </a>
                </li>

                <!-- LAPORAN -->
                <li class="nav-item dropdown">

                    <a
                        class="nav-link dropdown-toggle {{ request()->is('laporan*') ? 'active fw-semibold' : '' }}"
                        href="#"
                        role="button"
                        data-bs-toggle="dropdown"
                    >
                        📋 Laporan
                    </a>

                    <ul class="dropdown-menu dropdown-menu-end shadow border-0">

                        <li>
                            <a
                                class="dropdown-item"
                                href="/laporan/stok"
                            >
                                📦 Laporan Stok
                            </a>
                        </li>

                        <li>
                            <a
                                class="dropdown-item"
                                href="/laporan/transaksi"
                            >
                                🔄 Laporan Transaksi
                            </a>
                        </li>

                    </ul>

                </li>

            </ul>

        </div>

    </div>
</nav>

<style>
    .navbar {
        padding-top: 10px;
        padding-bottom: 10px;
    }

    .navbar-brand {
        line-height: 1.1;
    }

    .navbar-brand small {
        font-size: 11px;
    }

    .nav-link {
        border-radius: 8px;
        padding: 8px 12px !important;
        transition: .2s;
    }

    .nav-link:hover {
        background: rgba(255,255,255,.10);
    }

    .nav-link.active {
        background: rgba(255,255,255,.15);
    }

    .dropdown-menu {
        border-radius: 10px;
        padding: 8px;
    }

    .dropdown-item {
        border-radius: 7px;
        padding: 9px 12px;
    }

    .dropdown-item:hover {
        background: #f1f3f5;
    }
</style>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>