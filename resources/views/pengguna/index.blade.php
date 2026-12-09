@extends('layouts.app')

@section('title', 'Kelola Pengguna | BevWMS')

@section('content')
<div class="w-full px-margin py-margin space-y-margin">
    <div>
        <h1 class="font-headline-xl text-headline-xl text-text-primary tracking-tight">Kelola Pengguna</h1>
        <p class="font-body-md text-body-md text-text-secondary mt-0.5">Tambah akun Bartender atau Head Bar. Head Bar maksimal dua akun; akun Manajer Operasional baru tidak dapat ditambahkan.</p>
    </div>

    <div class="bg-card-surface rounded-xl shadow-sm border border-border-subtle/50 overflow-hidden">
        <div class="p-space-md bg-canvas-subtle border-b border-border-subtle/50">
            <h2 class="font-headline-md text-headline-md text-text-primary">Tambah Pengguna</h2>
        </div>
        <form action="{{ route('pengguna.store') }}" method="POST" class="p-space-md grid grid-cols-1 md:grid-cols-2 xl:grid-cols-5 gap-space-sm items-end">
            @csrf
            <div>
                <label class="block font-label-md text-label-md mb-1">Nama</label>
                <input name="name" required value="{{ old('name') }}" class="w-full h-10 px-3 bg-canvas-bg rounded-lg border border-border-subtle/60 focus:outline-none" type="text">
            </div>
            <div>
                <label class="block font-label-md text-label-md mb-1">Email</label>
                <input name="email" required value="{{ old('email') }}" class="w-full h-10 px-3 bg-canvas-bg rounded-lg border border-border-subtle/60 focus:outline-none" type="email">
            </div>
            <div>
                <label class="block font-label-md text-label-md mb-1">Role</label>
                <select name="role" class="w-full h-10 px-3 bg-canvas-bg rounded-lg border border-border-subtle/60 focus:outline-none">
                    @foreach([\App\Models\User::ROLE_BARTENDER, \App\Models\User::ROLE_HEAD_BAR] as $value)
                        <option value="{{ $value }}" @selected(old('role') === $value) @disabled($value === \App\Models\User::ROLE_HEAD_BAR && $headBarCount >= 2)>{{ \App\Models\User::ROLES[$value] }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block font-label-md text-label-md mb-1">Kata Sandi</label>
                <input name="password" required minlength="8" class="w-full h-10 px-3 bg-canvas-bg rounded-lg border border-border-subtle/60 focus:outline-none" type="password" autocomplete="new-password">
            </div>
            <div>
                <label class="block font-label-md text-label-md mb-1">Konfirmasi Sandi</label>
                <input name="password_confirmation" required minlength="8" class="w-full h-10 px-3 bg-canvas-bg rounded-lg border border-border-subtle/60 focus:outline-none" type="password" autocomplete="new-password">
            </div>
            <div class="md:col-span-2 xl:col-span-5 flex justify-end">
                <button type="submit" class="inline-flex items-center gap-space-xs px-space-lg py-2 rounded-lg bg-sidebar-surface text-on-primary hover:bg-sidebar-base font-label-md text-label-md font-semibold shadow-sm cursor-pointer">
                    <span class="material-symbols-outlined text-body-md">person_add</span>
                    Tambah Pengguna
                </button>
            </div>
        </form>
    </div>

    <div class="bg-card-surface rounded-xl shadow-sm border border-border-subtle/50 overflow-hidden">
        <div class="p-space-md bg-canvas-subtle border-b border-border-subtle/50">
            <h2 class="font-headline-md text-headline-md text-text-primary">Daftar Pengguna</h2>
        </div>
        <div class="divide-y divide-border-subtle/40">
            @foreach($users as $user)
                <div class="p-space-md">
                    <form action="{{ route('pengguna.update', $user) }}" method="POST" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-5 gap-space-sm items-end">
                        @csrf
                        @method('PUT')
                        <div>
                            <label class="block font-label-sm text-label-sm text-text-muted mb-1">Nama</label>
                            <input name="name" required value="{{ $user->name }}" class="w-full h-10 px-3 bg-canvas-bg rounded-lg border border-border-subtle/60 focus:outline-none" type="text">
                        </div>
                        <div>
                            <label class="block font-label-sm text-label-sm text-text-muted mb-1">Email</label>
                            <input name="email" required value="{{ $user->email }}" class="w-full h-10 px-3 bg-canvas-bg rounded-lg border border-border-subtle/60 focus:outline-none" type="email">
                        </div>
                        <div>
                            <label class="block font-label-sm text-label-sm text-text-muted mb-1">Role</label>
                            <select name="role" @disabled($user->is(auth()->user())) class="w-full h-10 px-3 bg-canvas-bg rounded-lg border border-border-subtle/60 focus:outline-none">
                                @foreach(\App\Models\User::ROLES as $value => $label)
                                    @if($value !== \App\Models\User::ROLE_MANAJER || $user->role === \App\Models\User::ROLE_MANAJER)
                                        <option value="{{ $value }}" @selected($user->role === $value) @disabled($value === \App\Models\User::ROLE_HEAD_BAR && $user->role !== $value && $headBarCount >= 2)>{{ $label }}</option>
                                    @endif
                                @endforeach
                            </select>
                            @if($user->is(auth()->user()))
                                <input type="hidden" name="role" value="{{ $user->role }}">
                            @endif
                        </div>
                        <div>
                            <label class="block font-label-sm text-label-sm text-text-muted mb-1">Sandi Baru (opsional)</label>
                            <input name="password" minlength="8" class="w-full h-10 px-3 bg-canvas-bg rounded-lg border border-border-subtle/60 focus:outline-none" type="password" autocomplete="new-password">
                        </div>
                        <div>
                            <label class="block font-label-sm text-label-sm text-text-muted mb-1">Konfirmasi Sandi</label>
                            <input name="password_confirmation" minlength="8" class="w-full h-10 px-3 bg-canvas-bg rounded-lg border border-border-subtle/60 focus:outline-none" type="password" autocomplete="new-password">
                        </div>
                        <div class="md:col-span-2 xl:col-span-5 flex justify-end gap-space-sm">
                            <button type="submit" class="px-4 py-2 rounded-lg bg-sidebar-surface text-on-primary hover:bg-sidebar-base font-label-md text-label-md cursor-pointer">Simpan</button>
                        </div>
                    </form>
                    @unless($user->is(auth()->user()))
                        <form action="{{ route('pengguna.destroy', $user) }}" method="POST" class="mt-space-xs flex justify-end" onsubmit="return confirm('Hapus pengguna ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="px-4 py-2 rounded-lg bg-status-danger-bg text-status-danger font-label-md text-label-md cursor-pointer">Hapus</button>
                        </form>
                    @endunless
                </div>
            @endforeach
        </div>
        @if ($users->hasPages())
            <div class="border-t border-border-subtle p-space-md">{{ $users->links() }}</div>
        @endif
    </div>
</div>
@endsection
