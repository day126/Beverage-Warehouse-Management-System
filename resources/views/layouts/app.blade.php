<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1.0" name="viewport"/>
    <meta content="web_dashboard" name="shell-type"/>
    <meta name="csrf-token" content="{{ csrf_token() }}"/>
    <title>@yield('title', 'Smart WMS - Minuman & Bar ERP')</title>

    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com" rel="preconnect"/>
    <link crossorigin="" href="https://fonts.gstatic.com" rel="preconnect"/>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet"/>

    <style>
        @layer base {
            html, body {
                margin: 0;
                padding: 0;
            }
            body {
                overscroll-behavior: none;
            }
            main > :first-child {
                margin-top: 0 !important;
            }
            main > :last-child {
                margin-bottom: 0 !important;
            }
        }
        ::-webkit-scrollbar {
            display: none;
        }
        /* Material symbols sizing fix */
        .material-symbols-outlined {
            font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24;
            user-select: none;
            vertical-align: middle;
        }
    </style>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="bg-canvas-bg font-body-md text-text-primary min-h-screen">
    <!-- Sidebar -->
    @include('layouts.sidebar')
    <button id="sidebarBackdrop" class="fixed inset-0 z-40 hidden bg-sidebar-base/50 md:hidden" type="button" aria-label="Tutup menu"></button>

    <!-- Main Content Area -->
    <div class="pl-0 md:pl-64">
        <!-- Top Header -->
        @include('layouts.header')

        <!-- Main Body -->
        <main class="relative pt-16 bg-canvas-bg min-h-screen">
            <!-- Flash Message -->
            @if(session('success'))
                <div class="mx-margin mt-margin p-space-md rounded-xl bg-status-safe-bg border border-status-safe/30 text-secondary flex items-center justify-between shadow-sm">
                    <div class="flex items-center gap-space-sm">
                        <span class="material-symbols-outlined text-headline-md text-status-safe">check_circle</span>
                        <span class="font-body-md font-medium">{{ session('success') }}</span>
                    </div>
                    <button type="button" onclick="this.parentElement.remove()" class="text-secondary hover:text-text-primary">
                        <span class="material-symbols-outlined text-body-lg">close</span>
                    </button>
                </div>
            @endif

            @if(session('error'))
                <div class="mx-margin mt-margin p-space-md rounded-xl bg-status-danger-bg border border-status-danger/30 text-status-danger flex items-center justify-between shadow-sm">
                    <div class="flex items-center gap-space-sm">
                        <span class="material-symbols-outlined text-headline-md">error</span>
                        <span class="font-body-md font-medium">{{ session('error') }}</span>
                    </div>
                    <button type="button" onclick="this.parentElement.remove()" class="text-status-danger hover:text-text-primary">
                        <span class="material-symbols-outlined text-body-lg">close</span>
                    </button>
                </div>
            @endif

            @if($errors->any())
                <div role="alert" class="mx-margin mt-margin p-space-md rounded-xl bg-status-danger-bg border border-status-danger/30 text-status-danger shadow-sm">
                    <p class="font-label-md text-label-md font-semibold">Periksa kembali data yang dimasukkan:</p>
                    <ul class="mt-1 list-disc pl-5 font-body-sm text-body-sm">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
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
            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape') closeSidebar();
            });
        });
    </script>
    @stack('scripts')
</body>
</html>
