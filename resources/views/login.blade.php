<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Smart WMS Minuman & Bar ERP</title>

    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com" rel="preconnect"/>
    <link crossorigin="" href="https://fonts.gstatic.com" rel="preconnect"/>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" rel="stylesheet"/>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[radial-gradient(circle_at_top_left,_rgba(16,185,129,0.18),transparent_30%),linear-gradient(135deg,#ecfdf5_0%,#eef5f4_28%,#f8fafc_100%)] font-sans p-4 md:p-8">
    <div class="mx-auto flex w-full max-w-6xl items-center justify-center min-h-[calc(100vh-2rem)]">
        <div class="grid w-full overflow-hidden rounded-[32px] border border-emerald-100 bg-white/80 shadow-[0_30px_80px_rgba(15,23,42,0.12)] backdrop-blur-xl md:grid-cols-[1.15fr_0.85fr]">
            <div class="relative hidden overflow-hidden bg-[linear-gradient(145deg,#163b32_0%,#0f2d27_45%,#1f4d42_100%)] p-8 text-white md:flex md:flex-col md:justify-between">
                <div class="absolute inset-0 bg-[radial-gradient(circle_at_top_left,_rgba(142,240,212,0.18),transparent_25%),radial-gradient(circle_at_bottom_right,_rgba(56,189,248,0.12),transparent_28%)]"></div>
                <div class="relative z-10">
                    <div class="inline-flex items-center gap-3 rounded-full border border-white/15 bg-white/5 px-3 py-1.5 backdrop-blur-sm">
                        <span class="material-symbols-outlined text-base text-emerald-200">warehouse</span>
                        <span class="text-xs font-semibold uppercase tracking-[0.18em] text-emerald-100">Smart WMS</span>
                    </div>
                </div>

                <div class="relative z-10 space-y-5">
                    <div class="inline-flex h-16 w-16 items-center justify-center rounded-2xl bg-white/10 shadow-lg shadow-emerald-950/20 backdrop-blur-sm">
                        <span class="material-symbols-outlined text-4xl text-emerald-200">inventory_2</span>
                    </div>
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.22em] text-emerald-100/80">Warehouse F&B</p>
                        <h1 class="mt-3 text-4xl font-bold tracking-tight">Control your cellar in real time.</h1>
                    </div>
                    <p class="max-w-md text-sm leading-6 text-emerald-50/80">
                        Platform untuk mengelola stok minuman, supplier, transaksi masuk-keluar, stock opname, dan resep cocktail dalam satu dashboard modern.
                    </p>
                </div>

                <div class="relative z-10 grid gap-3 sm:grid-cols-3">
                    <div class="rounded-2xl border border-white/10 bg-white/5 p-3 backdrop-blur-sm">
                        <div class="text-[10px] uppercase tracking-[0.18em] text-emerald-100/70">Stok</div>
                        <div class="mt-2 text-xl font-bold">Live</div>
                    </div>
                    <div class="rounded-2xl border border-white/10 bg-white/5 p-3 backdrop-blur-sm">
                        <div class="text-[10px] uppercase tracking-[0.18em] text-emerald-100/70">Opname</div>
                        <div class="mt-2 text-xl font-bold">Audit</div>
                    </div>
                    <div class="rounded-2xl border border-white/10 bg-white/5 p-3 backdrop-blur-sm">
                        <div class="text-[10px] uppercase tracking-[0.18em] text-emerald-100/70">Laporan</div>
                        <div class="mt-2 text-xl font-bold">Clear</div>
                    </div>
                </div>
            </div>

            <div class="flex items-center justify-center p-6 sm:p-8 lg:p-10">
                <div class="w-full max-w-md">
                    <div class="mb-7 text-center md:text-left">
                        <div class="mx-auto mb-4 inline-flex h-16 w-16 items-center justify-center rounded-2xl bg-[linear-gradient(135deg,#163b32_0%,#1c4d42_100%)] text-white shadow-lg shadow-emerald-900/15 md:mx-0">
                            <span class="material-symbols-outlined text-3xl text-emerald-200">warehouse</span>
                        </div>
                        <h2 class="text-2xl font-bold tracking-tight text-slate-900">Masuk ke Sistem</h2>
                        <p class="mt-2 text-sm text-slate-500">Gunakan kredensial akun warehouse Anda.</p>
                    </div>

                    @if ($errors->any())
                        <div class="mb-5 flex items-center gap-2 rounded-2xl border border-rose-200 bg-rose-50 p-3 text-sm text-rose-700">
                            <span class="material-symbols-outlined text-base shrink-0">error</span>
                            <span>{{ $errors->first() }}</span>
                        </div>
                    @endif

                    <form action="/login" method="POST" class="space-y-4">
                        @csrf

                        <div>
                            <label class="mb-1.5 block text-[11px] font-semibold uppercase tracking-[0.14em] text-slate-500">Username atau Email</label>
                            <div class="relative">
                                <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-lg">mail</span>
                                <input
                                    type="text"
                                    name="email"
                                    autocomplete="username"
                                    class="h-12 w-full rounded-xl border border-slate-200 bg-slate-50 pl-10 pr-3 text-sm text-slate-800 placeholder:text-slate-400 focus:border-emerald-400 focus:bg-white focus:outline-none"
                                    value="{{ old('email') }}"
                                    placeholder="admin atau nama@gudang.com"
                                    required
                                >
                            </div>
                        </div>

                        <div>
                            <label class="mb-1.5 block text-[11px] font-semibold uppercase tracking-[0.14em] text-slate-500">Kata Sandi</label>
                            <div class="relative">
                                <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-lg">lock</span>
                                <input
                                    type="password"
                                    name="password"
                                    autocomplete="current-password"
                                    class="h-12 w-full rounded-xl border border-slate-200 bg-slate-50 pl-10 pr-3 text-sm text-slate-800 placeholder:text-slate-400 focus:border-emerald-400 focus:bg-white focus:outline-none"
                                    placeholder="••••••••"
                                    required
                                >
                            </div>
                        </div>

                        <div class="flex justify-end">
                            <a href="{{ route('password.request') }}" class="text-sm text-emerald-700 hover:underline">Lupa Password?</a>
                        </div>

                        <div class="pt-2">
                            <button
                                type="submit"
                                class="flex h-12 w-full items-center justify-center gap-2 rounded-xl bg-[linear-gradient(135deg,#163b32_0%,#1d4d42_100%)] text-sm font-semibold text-white shadow-[0_15px_30px_rgba(22,59,50,0.22)] transition-transform hover:-translate-y-0.5"
                            >
                                <span class="material-symbols-outlined text-lg">login</span>
                                Masuk Dashboard
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="mt-6 text-center text-xs text-slate-500">
        &copy; {{ date('Y') }} Smart WMS • Warehouse F&B Cellar System
    </div>
</body>
</html>