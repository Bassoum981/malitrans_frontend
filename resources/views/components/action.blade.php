{{--
    Action discrète dans une ligne de tableau (lien ou bouton texte).
    <x-action href="…">Ouvrir</x-action>  <x-action variant="danger" @click="…">Supprimer</x-action>
    Variantes : default, strong, danger.
--}}
@props(['variant' => 'default', 'href' => null, 'type' => 'button'])
@php
    $classes = 'text-xs font-medium transition rounded focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-zinc-500 disabled:opacity-50 ' . match ($variant) {
        'strong' => 'text-zinc-900 dark:text-zinc-100 hover:underline',
        'danger' => 'text-red-600 dark:text-red-400 hover:text-red-700 dark:hover:text-red-300',
        default => 'text-zinc-600 dark:text-zinc-400 hover:text-zinc-900 dark:hover:text-zinc-100',
    };
@endphp
@if($href)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->class($classes) }}>{{ $slot }}</button>
@endif
