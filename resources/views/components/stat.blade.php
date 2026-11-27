{{-- Indicateur chiffré. <x-stat label="Billets" :value="12" detail="3 600 FCFA" href="…" tone="danger" /> --}}
@props(['label', 'value', 'detail' => null, 'href' => null, 'tone' => null])
@php
    $tag = $href ? 'a' : 'div';
    $couleur = match ($tone) { 'danger' => 'text-red-600 dark:text-red-400', 'warning' => 'text-amber-700 dark:text-amber-400', default => 'text-zinc-900 dark:text-zinc-100' };
@endphp
<{{ $tag }} @if($href) href="{{ $href }}" @endif {{ $attributes->class(['block bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-800 rounded-2xl px-5 py-4 shadow-sm', 'hover:border-zinc-300 dark:hover:border-zinc-700 transition' => $href]) }}>
    <div class="text-xs text-zinc-500 dark:text-zinc-400">{{ $label }}</div>
    <div class="text-2xl font-semibold mt-1 font-mono tabular-nums {{ $couleur }}">{{ $value }}</div>
    @if($detail)<div class="text-xs text-zinc-500 dark:text-zinc-400 mt-1">{{ $detail }}</div>@endif
</{{ $tag }}>
