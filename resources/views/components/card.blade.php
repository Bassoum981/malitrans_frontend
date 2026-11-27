{{-- Carte. <x-card title="Ajouter un arrêt" description="…" :padding="true"> … </x-card> (padding=false pour un tableau) --}}
@props(['title' => null, 'description' => null, 'padding' => true])
<div {{ $attributes->class(['bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-800 rounded-2xl shadow-sm', 'p-6' => $padding, 'overflow-hidden' => ! $padding]) }}>
    @if($title)
        <div @class(['flex items-start justify-between gap-3', 'mb-4' => $padding, 'px-6 py-4 border-b border-zinc-200 dark:border-zinc-800' => ! $padding])>
            <div>
                <h2 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">{{ $title }}</h2>
                @if($description)<p class="text-xs text-zinc-500 dark:text-zinc-400 mt-0.5">{{ $description }}</p>@endif
            </div>
            {{ $actions ?? '' }}
        </div>
    @endif
    {{ $slot }}
</div>
