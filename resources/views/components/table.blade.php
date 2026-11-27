{{--
    Tableau dans une carte. Colonnes : :columns="['Nom', 'Contact', ['Actions', 'right']]".
    <x-table :columns="…"> lignes <tr> </x-table>  ; pied optionnel : <x-slot:footer>…</x-slot:footer>
    Recherche instantanée : searchable (filtre les <tr data-recherche> côté navigateur).
--}}
@props(['columns' => [], 'searchable' => false, 'searchPlaceholder' => 'Rechercher…'])
<div {{ $attributes->class('bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-800 rounded-2xl overflow-hidden shadow-sm') }}
     @if($searchable) x-data="rechercheTableau()" @endif>
    @if($searchable)
        <div class="px-4 py-3 border-b border-zinc-200 dark:border-zinc-800 flex items-center gap-3">
            <svg class="w-4 h-4 text-zinc-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M11 18a7 7 0 100-14 7 7 0 000 14z"></path></svg>
            <input type="search" x-model="terme" x-ref="recherche" data-raccourci-recherche placeholder="{{ $searchPlaceholder }}" aria-label="{{ $searchPlaceholder }}"
                   class="flex-1 bg-transparent text-sm text-zinc-900 dark:text-zinc-100 placeholder:text-zinc-400 dark:placeholder:text-zinc-600 focus:outline-none">
            <span x-show="terme" x-cloak class="text-xs text-zinc-500 dark:text-zinc-400 tabular-nums" x-text="visibles + ' résultat' + (visibles > 1 ? 's' : '')"></span>
            <kbd x-show="!terme" class="hidden sm:inline-block px-1.5 py-0.5 rounded border border-zinc-200 dark:border-zinc-700 text-[10px] font-mono text-zinc-400">/</kbd>
        </div>
    @endif
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            @if($columns)
                <thead>
                <tr class="border-b border-zinc-200 dark:border-zinc-800 text-zinc-500 dark:text-zinc-400 text-xs uppercase tracking-wider bg-zinc-50 dark:bg-zinc-950/60">
                    @foreach($columns as $colonne)
                        @php [$libelle, $alignement] = is_array($colonne) ? $colonne + [1 => 'left'] : [$colonne, 'left']; @endphp
                        <th scope="col" @class(['px-6 py-4 font-medium whitespace-nowrap', 'text-right' => $alignement === 'right'])>{{ $libelle }}</th>
                    @endforeach
                </tr>
                </thead>
            @endif
            <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800/80 text-sm" @if($searchable) x-ref="corps" @endif>
                {{ $slot }}
            </tbody>
        </table>
        @if($searchable)
            <p x-show="terme && visibles === 0" x-cloak class="px-6 py-10 text-center text-sm text-zinc-500">Aucun résultat pour « <span x-text="terme"></span> ».</p>
        @endif
    </div>
    {{ $footer ?? '' }}
</div>
