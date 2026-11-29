@extends('layouts.app')

@section('title', 'Pengaturan | Smart WMS')

@section('content')
<div class="w-full px-4 py-6 md:px-6 md:py-8">
    <div class="mb-6 flex flex-col gap-3 md:flex-row md:items-end md:justify-between">
        <div>
            <span class="text-xs font-semibold uppercase tracking-[0.16em] text-emerald-700">Konfigurasi sistem</span>
            <h1 class="mt-2 text-3xl font-bold tracking-tight text-slate-900">Pengaturan</h1>
            <p class="mt-1 text-sm text-slate-600">Profil gudang, parameter operasional, dan akses akun.</p>
        </div>
        <span class="inline-flex items-center gap-2 self-start rounded-full border border-slate-200 bg-white px-3 py-1.5 text-xs font-medium text-slate-600 md:self-auto">
            <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
            {{ $isAdmin ? 'Administrator' : 'Akun pengguna' }}
        </span>
    </div>

    @unless($settingsAvailable)
        <div role="status" class="mb-6 flex items-start gap-3 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
            <span class="material-symbols-outlined text-lg">warning</span>
            <div>
                <p class="font-semibold">Penyimpanan pengaturan belum tersedia</p>
                <p class="mt-1">Halaman menampilkan nilai default. Jalankan migrasi <code>create_warehouse_settings_table</code> saat perubahan skema diizinkan agar pengaturan dapat disimpan.</p>
            </div>
        </div>
    @endunless

    <div class="grid gap-6 lg:grid-cols-[220px_minmax(0,1fr)]">
        <nav aria-label="Bagian pengaturan" class="flex gap-2 overflow-x-auto lg:sticky lg:top-24 lg:block lg:self-start">
            @can('manage-settings')
                <a href="#profil-gudang" class="shrink-0 rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm font-medium text-slate-700 hover:border-emerald-300 hover:text-emerald-800 lg:mb-2 lg:block">Profil gudang</a>
                <a href="#operasional" class="shrink-0 rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm font-medium text-slate-700 hover:border-emerald-300 hover:text-emerald-800 lg:mb-2 lg:block">Parameter operasional</a>
            @endcan
            @can('manage-point-rules')
                <a href="#aturan-poin" class="shrink-0 rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm font-medium text-slate-700 hover:border-emerald-300 hover:text-emerald-800 lg:mb-2 lg:block">Aturan konversi poin</a>
            @endcan
            <a href="#akun" class="shrink-0 rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm font-medium text-slate-700 hover:border-emerald-300 hover:text-emerald-800 lg:mb-2 lg:block">Akun saya</a>
            @can('manage-users')
                <a href="#pengguna" class="shrink-0 rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm font-medium text-slate-700 hover:border-emerald-300 hover:text-emerald-800 lg:block">Pengguna</a>
            @endcan
        </nav>

        <div class="min-w-0 space-y-6">
            @can('manage-settings')
            <section id="profil-gudang" class="scroll-mt-24 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-100 px-5 py-4 md:px-6">
                    <h2 class="text-lg font-semibold text-slate-900">Profil gudang</h2>
                    <p class="mt-1 text-sm text-slate-500">Identitas yang ditampilkan pada navigasi aplikasi.</p>
                </div>
                <form action="{{ route('settings.update') }}" method="POST" class="space-y-4 p-5 md:p-6">
                    @csrf
                    @method('PUT')
                    <div class="grid gap-4 md:grid-cols-2">
                        <div>
                            <label for="warehouse_name" class="mb-1.5 block text-sm font-medium text-slate-700">Nama gudang</label>
                            <input id="warehouse_name" name="warehouse_name" value="{{ old('warehouse_name', $settings->warehouse_name) }}" required maxlength="255" class="h-11 w-full rounded-lg border border-slate-300 px-3 text-sm text-slate-900 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-100">
                            @error('warehouse_name')<p class="mt-1 text-sm text-rose-600">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="warehouse_email" class="mb-1.5 block text-sm font-medium text-slate-700">Email gudang</label>
                            <input id="warehouse_email" name="email" type="email" value="{{ old('email', $settings->email) }}" maxlength="255" class="h-11 w-full rounded-lg border border-slate-300 px-3 text-sm text-slate-900 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-100">
                            @error('email')<p class="mt-1 text-sm text-rose-600">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="warehouse_phone" class="mb-1.5 block text-sm font-medium text-slate-700">Nomor telepon</label>
                            <input id="warehouse_phone" name="phone" value="{{ old('phone', $settings->phone) }}" maxlength="50" class="h-11 w-full rounded-lg border border-slate-300 px-3 text-sm text-slate-900 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-100">
                            @error('phone')<p class="mt-1 text-sm text-rose-600">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="warehouse_address" class="mb-1.5 block text-sm font-medium text-slate-700">Alamat</label>
                            <input id="warehouse_address" name="address" value="{{ old('address', $settings->address) }}" maxlength="5000" class="h-11 w-full rounded-lg border border-slate-300 px-3 text-sm text-slate-900 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-100">
                            @error('address')<p class="mt-1 text-sm text-rose-600">{{ $message }}</p>@enderror
                        </div>
                    </div>
                    <div class="flex justify-end border-t border-slate-100 pt-4">
                        <button type="submit" @disabled(!$settingsAvailable) class="inline-flex items-center gap-2 rounded-lg bg-emerald-800 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-900 disabled:cursor-not-allowed disabled:opacity-50">
                            <span class="material-symbols-outlined text-base">save</span>Simpan profil
                        </button>
                    </div>
                </form>
            </section>

            @can('manage-settings')
            <section id="operasional" class="scroll-mt-24 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-100 px-5 py-4 md:px-6">
                    <h2 class="text-lg font-semibold text-slate-900">Parameter operasional</h2>
                    <p class="mt-1 text-sm text-slate-500">Nilai ini menjadi default sistem; stok minimum tiap barang tetap dapat diatur per SKU.</p>
                </div>
                <form action="{{ route('settings.update') }}" method="POST" class="space-y-4 p-5 md:p-6">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="warehouse_name" value="{{ $settings->warehouse_name }}">
                    <input type="hidden" name="address" value="{{ $settings->address }}">
                    <input type="hidden" name="phone" value="{{ $settings->phone }}">
                    <input type="hidden" name="email" value="{{ $settings->email }}">
                    <div class="grid gap-4 sm:grid-cols-3">
                        <div>
                            <label for="default_stock_minimum" class="mb-1.5 block text-sm font-medium text-slate-700">Stok minimum default</label>
                            <input id="default_stock_minimum" name="default_stock_minimum" type="number" min="0" max="2147483647" required value="{{ old('default_stock_minimum', $settings->default_stock_minimum) }}" class="h-11 w-full rounded-lg border border-slate-300 px-3 text-sm text-slate-900 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-100">
                            @error('default_stock_minimum')<p class="mt-1 text-sm text-rose-600">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="critical_stock_threshold" class="mb-1.5 block text-sm font-medium text-slate-700">Batas stok kritis</label>
                            <input id="critical_stock_threshold" name="critical_stock_threshold" type="number" min="0" max="2147483647" required value="{{ old('critical_stock_threshold', $settings->critical_stock_threshold) }}" class="h-11 w-full rounded-lg border border-slate-300 px-3 text-sm text-slate-900 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-100">
                            @error('critical_stock_threshold')<p class="mt-1 text-sm text-rose-600">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="milliliters_per_point" class="mb-1.5 block text-sm font-medium text-slate-700">Ml per poin</label>
                            <input id="milliliters_per_point" name="milliliters_per_point" type="number" min="1" max="100000" required value="{{ old('milliliters_per_point', $settings->milliliters_per_point) }}" class="h-11 w-full rounded-lg border border-slate-300 px-3 text-sm text-slate-900 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-100">
                            @error('milliliters_per_point')<p class="mt-1 text-sm text-rose-600">{{ $message }}</p>@enderror
                        </div>
                    </div>
                    <div>
                        <label for="locations" class="mb-1.5 block text-sm font-medium text-slate-700">Daftar lokasi</label>
                        <textarea id="locations" name="locations" rows="4" required maxlength="5000" class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-900 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-100">{{ old('locations', implode("\n", $settings->locations ?? [])) }}</textarea>
                        @error('locations')<p class="mt-1 text-sm text-rose-600">{{ $message }}</p>@enderror
                    </div>
                    <div class="flex justify-end border-t border-slate-100 pt-4">
                        <button type="submit" @disabled(!$settingsAvailable) class="inline-flex items-center gap-2 rounded-lg bg-emerald-800 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-900 disabled:cursor-not-allowed disabled:opacity-50">
                            <span class="material-symbols-outlined text-base">tune</span>Simpan parameter
                        </button>
                    </div>
                </form>
            </section>
            @endcan
            @endcan

            @can('manage-point-rules')
                <section id="aturan-poin" class="scroll-mt-24 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4 md:px-6">
                        <div>
                            <h2 class="text-lg font-semibold text-slate-900">Aturan Konversi Poin</h2>
                            <p class="mt-1 text-sm text-slate-500">Aturan ukuran botol tertentu akan diprioritaskan sebelum rumus mililiter per poin.</p>
                        </div>
                        <a href="{{ route('settings.point-rules.create') }}" class="inline-flex items-center gap-2 rounded-lg bg-emerald-800 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-900">
                            <span class="material-symbols-outlined text-base">add</span>Tambah Aturan
                        </a>
                    </div>
                    <div class="overflow-x-auto p-5 md:p-6">
                        <table class="w-full text-left">
                            <thead class="bg-slate-50 text-[11px] font-semibold uppercase tracking-[0.12em] text-slate-500">
                                <tr>
                                    <th class="px-4 py-3">Volume (ml)</th>
                                    <th class="px-4 py-3">Poin</th>
                                    <th class="px-4 py-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse($pointRules as $pointRule)
                                    <tr>
                                        <td class="px-4 py-3 font-medium text-slate-800">{{ $pointRule->volume_ml }} ml</td>
                                        <td class="px-4 py-3 text-slate-700">{{ rtrim(rtrim(number_format((float) $pointRule->points, 2, '.', ''), '0'), '.') }} Poin</td>
                                        <td class="px-4 py-3">
                                            <div class="flex justify-end gap-2">
                                                <a href="{{ route('settings.point-rules.edit', $pointRule) }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm text-slate-700 hover:bg-slate-50">Edit</a>
                                                <form action="{{ route('settings.point-rules.destroy', $pointRule) }}" method="POST" onsubmit="return confirm('Hapus aturan poin ini?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="rounded-lg border border-rose-200 px-3 py-1.5 text-sm text-rose-600 hover:bg-rose-50">Hapus</button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="px-4 py-8 text-center text-sm text-slate-500">Belum ada aturan konversi poin khusus.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>
            @endcan

            <section id="akun" class="scroll-mt-24 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-100 px-5 py-4 md:px-6">
                    <h2 class="text-lg font-semibold text-slate-900">Akun saya</h2>
                    <p class="mt-1 text-sm text-slate-500">Perbarui identitas dan kredensial akun yang sedang digunakan.</p>
                </div>
                <div class="grid gap-6 p-5 md:grid-cols-2 md:p-6">
                    <form action="{{ route('settings.account.update') }}" method="POST" class="space-y-4">
                        @csrf
                        @method('PUT')
                        <div>
                            <label for="account_name" class="mb-1.5 block text-sm font-medium text-slate-700">Nama</label>
                            <input id="account_name" name="name" value="{{ old('name', auth()->user()->name) }}" required maxlength="255" class="h-11 w-full rounded-lg border border-slate-300 px-3 text-sm text-slate-900 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-100">
                            @error('name')<p class="mt-1 text-sm text-rose-600">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="account_email" class="mb-1.5 block text-sm font-medium text-slate-700">Email login</label>
                            <input id="account_email" name="email" type="email" value="{{ old('email', auth()->user()->email) }}" required maxlength="255" class="h-11 w-full rounded-lg border border-slate-300 px-3 text-sm text-slate-900 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-100">
                            @error('email')<p class="mt-1 text-sm text-rose-600">{{ $message }}</p>@enderror
                        </div>
                        <button type="submit" class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                            <span class="material-symbols-outlined text-base">person</span>Simpan profil akun
                        </button>
                    </form>

                    <form action="{{ route('settings.password.update') }}" method="POST" class="space-y-4 border-t border-slate-100 pt-5 md:border-l md:border-t-0 md:pl-6 md:pt-0">
                        @csrf
                        @method('PUT')
                        <div>
                            <label for="current_password" class="mb-1.5 block text-sm font-medium text-slate-700">Kata sandi saat ini</label>
                            <input id="current_password" name="current_password" type="password" autocomplete="current-password" required class="h-11 w-full rounded-lg border border-slate-300 px-3 text-sm text-slate-900 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-100">
                            @error('current_password')<p class="mt-1 text-sm text-rose-600">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="new_password" class="mb-1.5 block text-sm font-medium text-slate-700">Kata sandi baru</label>
                            <input id="new_password" name="password" type="password" autocomplete="new-password" minlength="8" required class="h-11 w-full rounded-lg border border-slate-300 px-3 text-sm text-slate-900 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-100">
                            @error('password')<p class="mt-1 text-sm text-rose-600">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="password_confirmation" class="mb-1.5 block text-sm font-medium text-slate-700">Konfirmasi kata sandi baru</label>
                            <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="8" required class="h-11 w-full rounded-lg border border-slate-300 px-3 text-sm text-slate-900 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-100">
                        </div>
                        <button type="submit" class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                            <span class="material-symbols-outlined text-base">lock_reset</span>Ubah kata sandi
                        </button>
                    </form>
                </div>
            </section>

            @can('manage-users')
                <section id="pengguna" class="scroll-mt-24 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-100 px-5 py-4 md:px-6">
                        <h2 class="text-lg font-semibold text-slate-900">Pengguna</h2>
                        <p class="mt-1 text-sm text-slate-500">Pengelolaan akun hanya tersedia untuk administrator utama.</p>
                    </div>
                    <form action="{{ route('settings.users.store') }}" method="POST" class="grid gap-3 border-b border-slate-100 p-5 md:grid-cols-2 md:p-6">
                        @csrf
                        <input name="name" value="{{ old('name') }}" placeholder="Nama pengguna" required maxlength="255" class="h-11 rounded-lg border border-slate-300 px-3 text-sm text-slate-900 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-100">
                        <input name="email" type="email" value="{{ old('email') }}" placeholder="Email login" required maxlength="255" class="h-11 rounded-lg border border-slate-300 px-3 text-sm text-slate-900 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-100">
                        <input name="password" type="password" placeholder="Kata sandi, minimal 8 karakter" required minlength="8" autocomplete="new-password" class="h-11 rounded-lg border border-slate-300 px-3 text-sm text-slate-900 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-100">
                        <div class="flex gap-3">
                            <input name="password_confirmation" type="password" placeholder="Konfirmasi kata sandi" required minlength="8" autocomplete="new-password" class="h-11 min-w-0 flex-1 rounded-lg border border-slate-300 px-3 text-sm text-slate-900 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-100">
                            <button type="submit" class="inline-flex shrink-0 items-center gap-2 rounded-lg bg-emerald-800 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-900">
                                <span class="material-symbols-outlined text-base">person_add</span>Tambah
                            </button>
                        </div>
                        @foreach(['name', 'email', 'password'] as $field)
                            @error($field)<p class="text-sm text-rose-600">{{ $message }}</p>@enderror
                        @endforeach
                    </form>

                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[760px] text-left">
                            <thead class="bg-slate-50 text-[11px] font-semibold uppercase tracking-[0.12em] text-slate-500">
                                <tr>
                                    <th class="px-5 py-3">Nama</th>
                                    <th class="px-5 py-3">Email</th>
                                    <th class="px-5 py-3">Kata sandi baru</th>
                                    <th class="px-5 py-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach($users as $managedUser)
                                    <tr>
                                        <td colspan="4" class="p-0">
                                            @if(! $managedUser->can('manage-users'))
                                                <form action="{{ route('settings.users.update', $managedUser) }}" method="POST" class="grid items-center gap-2 px-4 py-3 md:grid-cols-[1fr_1.2fr_1fr_auto]">
                                                    @csrf
                                                    @method('PUT')
                                                    <input name="name" value="{{ $managedUser->name }}" required maxlength="255" aria-label="Nama {{ $managedUser->name }}" class="h-10 min-w-0 rounded-lg border border-slate-300 px-2.5 text-sm text-slate-800 focus:border-emerald-500 focus:outline-none">
                                                    <input name="email" type="email" value="{{ $managedUser->email }}" required maxlength="255" aria-label="Email {{ $managedUser->name }}" class="h-10 min-w-0 rounded-lg border border-slate-300 px-2.5 text-sm text-slate-800 focus:border-emerald-500 focus:outline-none">
                                                    <div class="space-y-1">
                                                        <input name="password" type="password" minlength="8" autocomplete="new-password" placeholder="Kosong = tetap" aria-label="Kata sandi baru {{ $managedUser->name }}" class="h-10 w-full min-w-0 rounded-lg border border-slate-300 px-2.5 text-sm text-slate-800 focus:border-emerald-500 focus:outline-none">
                                                        <input name="password_confirmation" type="password" minlength="8" autocomplete="new-password" placeholder="Konfirmasi" aria-label="Konfirmasi kata sandi {{ $managedUser->name }}" class="h-10 w-full min-w-0 rounded-lg border border-slate-300 px-2.5 text-sm text-slate-800 focus:border-emerald-500 focus:outline-none">
                                                    </div>
                                                    <div class="flex justify-end gap-2">
                                                        <button type="submit" title="Simpan akun" class="flex h-10 w-10 items-center justify-center rounded-lg border border-slate-300 text-slate-600 hover:bg-slate-50">
                                                            <span class="material-symbols-outlined text-lg">save</span>
                                                        </button>
                                                        <button type="submit" form="delete-user-{{ $managedUser->id }}" title="Hapus akun" class="flex h-10 w-10 items-center justify-center rounded-lg border border-rose-200 text-rose-600 hover:bg-rose-50">
                                                            <span class="material-symbols-outlined text-lg">delete</span>
                                                        </button>
                                                    </div>
                                                </form>
                                                @error('name')<p class="px-5 pb-2 text-sm text-rose-600">{{ $message }}</p>@enderror
                                                @error('email')<p class="px-5 pb-2 text-sm text-rose-600">{{ $message }}</p>@enderror
                                                @error('password')<p class="px-5 pb-2 text-sm text-rose-600">{{ $message }}</p>@enderror
                                                <form id="delete-user-{{ $managedUser->id }}" action="{{ route('settings.users.destroy', $managedUser) }}" method="POST" class="hidden">
                                                    @csrf
                                                    @method('DELETE')
                                                </form>
                                            @else
                                                <div class="flex items-center justify-between gap-3 px-5 py-4">
                                                    <div>
                                                        <p class="text-sm font-semibold text-slate-900">{{ $managedUser->name }}</p>
                                                        <p class="mt-0.5 text-sm text-slate-500">{{ $managedUser->email }}</p>
                                                    </div>
                                                    <span class="rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700">Admin utama</span>
                                                </div>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @if($users->hasPages())
                        <div class="border-t border-slate-100 px-5 py-4">{{ $users->links() }}</div>
                    @endif
                </section>
            @endcan
        </div>
    </div>
</div>
@endsection
