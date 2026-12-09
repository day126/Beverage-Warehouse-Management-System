<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1.0" name="viewport"/>
    <meta content="web_dashboard" name="shell-type"/>
    <meta name="csrf-token" content="{{ csrf_token() }}"/>
    <title>@yield('title', config('app.name').' - Beverage Warehouse Management System')</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="min-h-screen bg-slate-50 font-sans text-slate-900 antialiased">
    <!-- Sidebar -->
    @include('layouts.sidebar')
    <button id="sidebarBackdrop" class="fixed inset-0 z-40 hidden bg-sidebar-base/50 md:hidden" type="button" aria-label="Tutup menu"></button>

    <!-- Main Content Area -->
    <div class="app-shell">
        <!-- Top Header -->
        @include('layouts.header')

        <!-- Main Body -->
        <main class="relative min-h-screen bg-[radial-gradient(circle_at_top_right,rgba(6,182,212,0.08),transparent_28rem)] pt-18">
            @if(session('success') || session('error'))
                <div class="toast-stack" id="toastStack">
                    @if(session('success'))
                        <div class="toast toast-success" role="status">
                            <span class="material-symbols-outlined">check_circle</span>
                            <span class="flex-1 text-sm font-medium">{{ session('success') }}</span>
                            <button type="button" data-toast-close aria-label="Tutup"><span class="material-symbols-outlined text-base">close</span></button>
                        </div>
                    @endif
                    @if(session('error'))
                        <div class="toast toast-error" role="alert">
                            <span class="material-symbols-outlined">error</span>
                            <span class="flex-1 text-sm font-medium">{{ session('error') }}</span>
                            <button type="button" data-toast-close aria-label="Tutup"><span class="material-symbols-outlined text-base">close</span></button>
                        </div>
                    @endif
                </div>
            @endif

            @if($errors->any())
                <div role="alert" class="mx-margin mt-margin p-4 rounded-xl bg-red-50 border border-red-200 text-red-800 shadow-sm flex gap-3">
                    <span class="material-symbols-outlined text-red-600">error</span>
                    <div>
                        <p class="text-sm font-semibold">Periksa kembali data yang dimasukkan:</p>
                        <ul class="mt-1 list-disc pl-5 text-sm">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endif
            @yield('content')
        </main>
    </div>

    <!-- Drawers & Modals -->
    @yield('drawers')

    <!-- Scripts -->
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const sidebar = document.getElementById('appSidebar');
            const backdrop = document.getElementById('sidebarBackdrop');
            const toggle = document.getElementById('sidebarToggle');
            const collapse = document.getElementById('sidebarCollapse');
            const body = document.body;

            if (localStorage.getItem('sidebarCollapsed') === '1') body.classList.add('sidebar-collapsed');

            function closeSidebar() {
                sidebar.classList.add('-translate-x-full');
                backdrop.classList.add('hidden');
                toggle.setAttribute('aria-expanded', 'false');
            }

            toggle.addEventListener('click', function () {
                const isOpen = !sidebar.classList.contains('-translate-x-full');
                sidebar.classList.toggle('-translate-x-full', isOpen);
                backdrop.classList.toggle('hidden', isOpen);
                toggle.setAttribute('aria-expanded', String(!isOpen));
            });
            backdrop.addEventListener('click', closeSidebar);

            collapse.addEventListener('click', function () {
                const collapsed = body.classList.toggle('sidebar-collapsed');
                localStorage.setItem('sidebarCollapsed', collapsed ? '1' : '0');
            });

            const menuButton = document.getElementById('userMenuButton');
            const menuPanel = document.getElementById('userMenuPanel');
            menuButton.addEventListener('click', function (event) {
                event.stopPropagation();
                const hidden = menuPanel.classList.toggle('hidden');
                menuButton.setAttribute('aria-expanded', String(!hidden));
            });
            document.addEventListener('click', function (event) {
                if (!menuPanel.contains(event.target)) menuPanel.classList.add('hidden');
            });
            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape') { closeSidebar(); menuPanel.classList.add('hidden'); }
            });

            document.querySelectorAll('[data-toast-close]').forEach(function (b) {
                b.addEventListener('click', function () { b.closest('.toast').remove(); });
            });
            setTimeout(function () {
                document.querySelectorAll('.toast').forEach(function (t) { t.remove(); });
            }, 6000);
        });
    </script>
    @stack('scripts')
</body>
</html>
