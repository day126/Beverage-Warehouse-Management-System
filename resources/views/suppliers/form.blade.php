@extends('layouts.app')

@section('title', ($supplier->exists ? 'Edit' : 'Tambah').' Supplier | Smart WMS Minuman & Bar ERP')

@section('content')
<div class="mx-auto w-full max-w-3xl px-margin py-margin">
    <div class="mb-margin">
        <a href="{{ route('suppliers.index') }}" class="font-body-sm text-body-sm text-secondary hover:underline">← Kembali ke Supplier</a>
        <h1 class="mt-2 font-headline-xl text-headline-xl text-text-primary">{{ $supplier->exists ? 'Edit Supplier' : 'Tambah Supplier' }}</h1>
    </div>

    <form action="{{ $supplier->exists ? route('suppliers.update', $supplier) : route('suppliers.store') }}" method="POST" class="space-y-space-md rounded-xl border border-border-subtle bg-card-surface p-space-lg shadow-sm">
        @csrf
        @if($supplier->exists)
            @method('PUT')
        @endif

        <div>
            <label for="name" class="mb-1 block font-label-md text-label-md text-text-primary">Nama supplier *</label>
            <input id="name" name="name" required maxlength="255" value="{{ old('name', $supplier->name) }}" class="h-10 w-full rounded-lg border border-border-subtle bg-canvas-bg px-3 text-body-md focus:border-secondary focus:outline-none">
        </div>

        <div class="grid gap-space-md sm:grid-cols-2">
            <div>
                <label for="contact_name" class="mb-1 block font-label-md text-label-md text-text-primary">Nama kontak</label>
                <input id="contact_name" name="contact_name" maxlength="255" value="{{ old('contact_name', $supplier->contact_name) }}" class="h-10 w-full rounded-lg border border-border-subtle bg-canvas-bg px-3 text-body-md focus:border-secondary focus:outline-none">
            </div>
            <div>
                <label for="phone" class="mb-1 block font-label-md text-label-md text-text-primary">Telepon</label>
                <input id="phone" name="phone" maxlength="50" value="{{ old('phone', $supplier->phone) }}" class="h-10 w-full rounded-lg border border-border-subtle bg-canvas-bg px-3 text-body-md focus:border-secondary focus:outline-none">
            </div>
        </div>

        <div>
            <label for="email" class="mb-1 block font-label-md text-label-md text-text-primary">Email</label>
            <input id="email" name="email" type="email" maxlength="255" value="{{ old('email', $supplier->email) }}" class="h-10 w-full rounded-lg border border-border-subtle bg-canvas-bg px-3 text-body-md focus:border-secondary focus:outline-none">
        </div>

        <div>
            <label for="address" class="mb-1 block font-label-md text-label-md text-text-primary">Alamat</label>
            <textarea id="address" name="address" rows="3" maxlength="5000" class="w-full rounded-lg border border-border-subtle bg-canvas-bg p-3 text-body-md focus:border-secondary focus:outline-none">{{ old('address', $supplier->address) }}</textarea>
        </div>

        <div>
            <label for="notes" class="mb-1 block font-label-md text-label-md text-text-primary">Catatan</label>
            <textarea id="notes" name="notes" rows="3" maxlength="5000" class="w-full rounded-lg border border-border-subtle bg-canvas-bg p-3 text-body-md focus:border-secondary focus:outline-none">{{ old('notes', $supplier->notes) }}</textarea>
        </div>

        <label class="inline-flex items-center gap-space-sm font-body-md text-body-md text-text-primary">
            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $supplier->exists ? $supplier->is_active : true))>
            Supplier aktif dan dapat dipilih untuk transaksi
        </label>

        <div class="flex justify-end gap-space-sm border-t border-border-subtle pt-space-md">
            <a href="{{ route('suppliers.index') }}" class="rounded-lg border border-border-subtle px-space-md py-2 font-label-md text-label-md text-text-secondary">Batal</a>
            <button type="submit" class="rounded-lg bg-sidebar-surface px-space-md py-2 font-label-md text-label-md text-on-primary hover:bg-sidebar-base">Simpan Supplier</button>
        </div>
    </form>
</div>
@endsection
