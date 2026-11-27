{{--
    Fenêtre modale pilotée par une variable Alpine du parent.
    <x-modal show="editModalOpen" title="Modifier la ligne" description="…" width="lg"> … </x-modal>
    Titre dynamique : <x-slot:title>Annuler <span x-text="numero"></span></x-slot:title>
    Échap et clic à l'extérieur ferment ; le focus est piégé dans la fenêtre (plugin Alpine Focus).
--}}
@props(['show', 'title' => null, 'description' => null, 'width' => 'md'])
@php
    $largeur = ['sm' => 'max-w-sm', 'md' => 'max-w-md', 'lg' => 'max-w-xl', 'xl' => 'max-w-2xl'][$width] ?? 'max-w-md';
@endphp
<div x-show="{{ $show }}" x-cloak
     x-transition:enter="ease-out duration-150" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
     x-transition:leave="ease-in duration-100" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
     @keydown.escape.window="{{ $show }} = false"
     class="fixed inset-0 z-50 flex items-start sm:items-center justify-center bg-zinc-950/60 dark:bg-black/80 backdrop-blur-sm p-4 overflow-y-auto"
     role="dialog" aria-modal="true">
    <div x-show="{{ $show }}" x-trap.noscroll="{{ $show }}" @click.outside="{{ $show }} = false"
         x-transition:enter="ease-out duration-150" x-transition:enter-start="opacity-0 translate-y-2 scale-[0.98]" x-transition:enter-end="opacity-100 translate-y-0 scale-100"
         {{ $attributes->class("bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-800 rounded-2xl {$largeur} w-full p-6 shadow-2xl my-8") }}>
        @if($title)
            <div class="flex items-start justify-between gap-4 mb-5">
                <div>
                    <h3 class="text-lg font-semibold text-zinc-900 dark:text-zinc-100">{{ $title }}</h3>
                    @if($description)<p class="text-sm text-zinc-500 dark:text-zinc-400 mt-1">{{ $description }}</p>@endif
                </div>
                <button type="button" @click="{{ $show }} = false" class="p-1 -m-1 rounded-lg text-zinc-400 hover:text-zinc-900 dark:hover:text-zinc-200 transition" aria-label="Fermer">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
            </div>
        @endif
        {{ $slot }}
    </div>
</div>
