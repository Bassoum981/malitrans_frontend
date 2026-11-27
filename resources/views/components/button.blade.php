{{--
    Bouton ou lien stylé. <x-button>Enregistrer</x-button>  <x-button variant="secondary" href="…">Retour</x-button>
    Variantes : primary, secondary, outline, danger, danger-ghost. Tailles : sm, md.
    Les boutons de soumission sont désactivés pendant l'envoi (resources/js/app.js).
--}}
@props(['variant' => 'primary', 'size' => 'md', 'href' => null, 'type' => 'submit'])
@php
    $classes = \Illuminate\Support\Arr::toCssClasses([
        'inline-flex items-center justify-center gap-2 font-medium whitespace-nowrap transition disabled:opacity-60 disabled:cursor-not-allowed focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-zinc-500',
        match ($size) { 'sm' => 'px-3 py-1.5 text-xs rounded-lg', default => 'px-4 py-2.5 text-sm rounded-xl' },
        match ($variant) {
            'secondary' => 'bg-zinc-100 dark:bg-zinc-800 hover:bg-zinc-200 dark:hover:bg-zinc-700 text-zinc-700 dark:text-zinc-300',
            'outline' => 'bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-800 hover:bg-zinc-100 dark:hover:bg-zinc-800 text-zinc-700 dark:text-zinc-300 shadow-sm',
            'danger' => 'bg-red-600 hover:bg-red-500 text-white shadow-sm',
            'danger-ghost' => 'text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-500/10',
            default => 'bg-zinc-900 dark:bg-zinc-100 hover:bg-zinc-800 dark:hover:bg-white text-zinc-50 dark:text-zinc-950 shadow-sm',
        },
    ]);
@endphp
@if($href)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->class($classes) }}>{{ $slot }}</button>
@endif
