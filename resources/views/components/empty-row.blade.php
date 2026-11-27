{{-- Ligne « aucun élément » d'un tableau. <x-empty-row :colspan="5" title="Aucun chauffeur" description="…"> action </x-empty-row> --}}
@props(['colspan' => 1, 'title', 'description' => null, 'icon' => 'M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4'])
<tr data-vide>
    <td colspan="{{ $colspan }}" class="px-6 py-14">
        <div class="flex flex-col items-center text-center">
            <div class="w-11 h-11 rounded-xl bg-zinc-100 dark:bg-zinc-800 border border-zinc-200 dark:border-zinc-700 flex items-center justify-center mb-3">
                <svg class="w-5 h-5 text-zinc-400 dark:text-zinc-500" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}"></path></svg>
            </div>
            <p class="text-sm font-medium text-zinc-700 dark:text-zinc-300">{{ $title }}</p>
            @if($description)<p class="text-xs text-zinc-500 dark:text-zinc-400 mt-1 max-w-sm">{{ $description }}</p>@endif
            @if($slot->isNotEmpty())<div class="mt-4">{{ $slot }}</div>@endif
        </div>
    </td>
</tr>
