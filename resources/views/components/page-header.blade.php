{{-- En-tête de page : titre, description et actions (slot). <x-page-header title="Trajets" description="…"> boutons </x-page-header> --}}
@props(['title', 'description' => null, 'back' => null, 'backLabel' => 'Retour'])
<div {{ $attributes->class('flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-8') }}>
    <div class="min-w-0">
        <h1 class="text-2xl font-semibold tracking-tight text-zinc-900 dark:text-zinc-100">{{ $title }}</h1>
        @if($description)<p class="text-zinc-500 dark:text-zinc-400 text-sm mt-1">{{ $description }}</p>@endif
        {{ $meta ?? '' }}
    </div>
    @if($back || $slot->isNotEmpty())
        <div class="flex flex-wrap items-center gap-3 shrink-0">
            @if($back)
                <a href="{{ $back }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-zinc-600 dark:text-zinc-400 hover:text-zinc-900 dark:hover:text-zinc-200 transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
                    {{ $backLabel }}
                </a>
            @endif
            {{ $slot }}
        </div>
    @endif
</div>
