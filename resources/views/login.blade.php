<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | BevWMS</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen overflow-x-hidden bg-[linear-gradient(135deg,#082f49_0%,#0369a1_52%,#0f766e_100%)] font-sans text-white">
    <div class="pointer-events-none fixed inset-0 overflow-hidden" aria-hidden="true">
        <div class="auth-blob absolute -top-32 -left-24 h-96 w-96 rounded-full bg-[#00b4d8]/35 blur-3xl"></div>
        <div class="auth-blob absolute top-1/3 -right-32 h-[28rem] w-[28rem] rounded-full bg-[#0077b6]/40 blur-3xl" style="animation-delay:-6s"></div>
        <div class="auth-blob absolute -bottom-40 left-1/3 h-96 w-96 rounded-full bg-[#00b4d8]/25 blur-3xl" style="animation-delay:-12s"></div>
        <div class="absolute inset-0 bg-[linear-gradient(rgba(255,255,255,0.03)_1px,transparent_1px),linear-gradient(90deg,rgba(255,255,255,0.03)_1px,transparent_1px)] bg-[size:48px_48px]"></div>
    </div>

    <div class="relative mx-auto flex min-h-screen w-full max-w-6xl items-center justify-center p-4 md:p-8">
        <div class="anim-fade-up grid w-full overflow-hidden rounded-[2rem] border border-white/20 bg-white/10 shadow-[0_32px_90px_rgba(8,47,73,0.42)] backdrop-blur-xl md:grid-cols-[1.08fr_0.92fr]">
            <div class="relative hidden flex-col justify-center gap-10 bg-[linear-gradient(155deg,#ffffff_0%,#ecfeff_58%,#cffafe_100%)] p-10 md:flex lg:p-14">
                <div class="space-y-6">
                    <x-logo class="auth-float" />
                    <div>
                        <p class="text-xs font-bold uppercase tracking-[0.24em] text-cyan-700">Beverage Warehouse</p>
                        <h1 class="mt-3 text-4xl font-extrabold leading-tight tracking-tight text-slate-900 lg:text-5xl">Kendalikan stok minuman<br><span class="text-cyan-600">secara real-time.</span></h1>
                    </div>
                    <p class="max-w-md text-sm font-medium leading-6 text-slate-600">
                        Kelola stok minuman, barang masuk dan keluar, riwayat transaksi, serta laporan dalam satu dashboard modern.
                    </p>
                </div>

                <div class="grid gap-3 sm:grid-cols-3">
                    @foreach([['Stok', 'Live', 'sensors'], ['Transaksi', 'Tercatat', 'receipt_long'], ['Laporan', 'Jelas', 'insights']] as $i => $f)
                        <div class="anim-fade-up rounded-2xl border border-[#0077b6]/20 bg-white p-3 shadow-sm" style="animation-delay: {{ 0.3 + $i * 0.12 }}s">
                            <span class="material-symbols-outlined text-[#0077b6] text-xl">{{ $f[2] }}</span>
                            <div class="mt-1 text-[11px] font-bold uppercase tracking-[0.18em] text-[#03045e]">{{ $f[0] }}</div>
                            <div class="text-lg font-extrabold text-[#0077b6]">{{ $f[1] }}</div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="flex items-center justify-center bg-white p-6 text-slate-900 sm:p-10 lg:p-14">
                <div class="w-full max-w-sm">
                    <div class="anim-fade-up mb-8 text-center md:text-left">
                        <x-logo class="mb-7 md:hidden" />
                        <p class="text-xs font-bold uppercase tracking-[0.2em] text-cyan-700">BevWMS Console</p>
                        <h2 class="mt-2 text-3xl font-extrabold tracking-tight text-slate-900">Selamat datang</h2>
                        <p class="mt-2 text-sm leading-6 text-slate-500">Masuk untuk memantau inventaris dan operasional gudang minuman Anda.</p>
                    </div>

                    @if ($errors->any())
                        <div class="auth-shake mb-5 flex items-center gap-2 rounded-xl border border-rose-200 bg-rose-50 p-3 text-sm text-rose-700" role="alert">
                            <span class="material-symbols-outlined text-base shrink-0">error</span>
                            <span>{{ $errors->first() }}</span>
                        </div>
                    @endif

                    <form action="/login" method="POST" class="space-y-5" id="loginForm">
                        @csrf
                        <div class="anim-fade-up" style="animation-delay:.1s">
                            <label for="email" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-500">Username atau Email</label>
                            <div class="relative">
                                <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-lg text-slate-400">mail</span>
                                <input id="email" type="text" name="email" autocomplete="username" required value="{{ old('email') }}" placeholder="admin atau nama@gudang.com"
                                    class="h-12 w-full rounded-xl border border-slate-300 bg-white pl-10 pr-3 text-sm text-[#03045e] placeholder:text-slate-400 transition focus:border-[#00b4d8] focus:bg-white focus:outline-none focus:ring-4 focus:ring-[#00b4d8]/20">
                            </div>
                        </div>

                        <div class="anim-fade-up" style="animation-delay:.2s">
                            <label for="password" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-500">Kata Sandi</label>
                            <div class="relative">
                                <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-lg text-slate-400">lock</span>
                                <input id="password" type="password" name="password" autocomplete="current-password" required placeholder="••••••••"
                                    class="h-12 w-full rounded-xl border border-slate-300 bg-white pl-10 pr-11 text-sm text-[#03045e] placeholder:text-slate-400 transition focus:border-[#00b4d8] focus:bg-white focus:outline-none focus:ring-4 focus:ring-[#00b4d8]/20">
                                <button type="button" id="togglePassword" aria-label="Tampilkan kata sandi" class="absolute right-2 top-1/2 flex h-8 w-8 -translate-y-1/2 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100 hover:text-slate-600">
                                    <span class="material-symbols-outlined text-lg">visibility</span>
                                </button>
                            </div>
                        </div>

                        <div class="anim-fade-up flex justify-end" style="animation-delay:.3s">
                            <a href="{{ route('password.request') }}" class="text-sm font-medium text-[#0077b6] hover:underline">Lupa password?</a>
                        </div>

                        <div class="anim-fade-up" style="animation-delay:.4s">
                            <button type="submit" class="flex h-12 w-full items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-sky-600 to-cyan-500 text-sm font-bold text-white shadow-lg shadow-cyan-600/25 transition hover:-translate-y-0.5 hover:shadow-xl hover:shadow-cyan-600/30 active:translate-y-0">
                                <span class="material-symbols-outlined text-lg">login</span>
                                Masuk Dashboard
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <p class="relative pb-6 text-center text-xs text-cyan-100/75">&copy; {{ date('Y') }} BevWMS &bull; Beverage Warehouse Management System</p>

    <script>
        document.getElementById('togglePassword').addEventListener('click', function () {
            const input = document.getElementById('password');
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            this.querySelector('span').textContent = show ? 'visibility_off' : 'visibility';
        });
    </script>
</body>
</html>
