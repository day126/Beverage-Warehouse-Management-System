@props([
    'inverse' => false,
    'compact' => false,
])

<div {{ $attributes->merge(['class' => 'flex items-center gap-3']) }}>
    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-cyan-400 via-sky-500 to-blue-600 text-white shadow-lg shadow-cyan-950/25" aria-hidden="true">
        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
            <path d="M3.5 9.5 12 4l8.5 5.5V20H3.5V9.5Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/>
            <path d="M8 20v-6h8v6M3.5 9.5 8 12l4-2.5 4 2.5 4.5-2.5M10 7v2.5M14 7v2.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
    </span>

    @unless($compact)
        <span class="nav-label min-w-0">
            <span class="block truncate text-lg font-extrabold leading-tight tracking-tight {{ $inverse ? 'text-white' : 'text-slate-900' }}">BevWMS</span>
            <span class="block truncate text-[9px] font-bold uppercase leading-4 tracking-[0.22em] {{ $inverse ? 'text-cyan-200' : 'text-cyan-700' }}">Beverage Warehouse</span>
        </span>
    @endunless
</div>
