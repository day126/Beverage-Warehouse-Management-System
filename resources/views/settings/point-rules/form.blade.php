@extends('layouts.app')

@section('title', ($pointRule->exists ? 'Edit' : 'Tambah').' Aturan Poin | Smart WMS')

@section('content')
<div class="w-full max-w-2xl px-margin py-margin">
    <div class="mb-6">
        <a href="{{ route('settings.index') }}#aturan-poin" class="text-sm text-secondary hover:underline">← Kembali ke Pengaturan</a>
        <h1 class="mt-2 font-headline-xl text-headline-xl text-text-primary">
            {{ $pointRule->exists ? 'Edit Aturan Poin' : 'Tambah Aturan Poin' }}
        </h1>
    </div>

    <form
        action="{{ $pointRule->exists ? route('settings.point-rules.update', $pointRule) : route('settings.point-rules.store') }}"
        method="POST"
        class="space-y-5 rounded-xl border border-slate-200 bg-white p-6 shadow-sm"
    >
        @csrf
        @if($pointRule->exists)
            @method('PUT')
        @endif

        <div>
            <label for="volume_ml" class="mb-1 block text-sm font-medium text-slate-700">Volume botol (ml)</label>
            <input id="volume_ml" name="volume_ml" type="number" min="1" max="100000" required value="{{ old('volume_ml', $pointRule->volume_ml) }}"
                class="h-11 w-full rounded-lg border border-slate-300 px-3 text-sm text-slate-900 focus:border-emerald-500 focus:outline-none">
            @error('volume_ml')<p class="mt-1 text-sm text-rose-600">{{ $message }}</p>@enderror
        </div>

        <div>
            <label for="points" class="mb-1 block text-sm font-medium text-slate-700">Nilai poin</label>
            <input id="points" name="points" type="number" min="0" max="999999.99" step="0.01" required value="{{ old('points', $pointRule->points) }}"
                class="h-11 w-full rounded-lg border border-slate-300 px-3 text-sm text-slate-900 focus:border-emerald-500 focus:outline-none">
            @error('points')<p class="mt-1 text-sm text-rose-600">{{ $message }}</p>@enderror
        </div>

        <div class="flex justify-end gap-3 border-t border-slate-100 pt-4">
            <a href="{{ route('settings.index') }}#aturan-poin" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700">Batal</a>
            <button type="submit" class="rounded-lg bg-emerald-800 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-900">
                {{ $pointRule->exists ? 'Simpan Perubahan' : 'Tambah Aturan' }}
            </button>
        </div>
    </form>
</div>
@endsection
