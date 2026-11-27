{{--
    Pagination d'une liste paginée de l'API.
    Paramètres : $pagination = MaliTransApiService::page() (page comptée à partir de 0 côté API).
    Les paramètres de la requête courante (filtres) sont conservés ; la page affichée commence à 1.
--}}
@php
    $courante = $pagination['page'] + 1;
    $total = max(1, $pagination['totalPages']);
    $lien = fn (int $p) => request()->fullUrlWithQuery(['page' => $p]);
    $bouton = 'px-3 py-1.5 rounded-lg text-xs font-medium border border-zinc-200 dark:border-zinc-800 transition';
@endphp

@if($pagination['totalElements'] > 0)
    <div class="flex flex-col sm:flex-row items-center justify-between gap-3 px-6 py-4 border-t border-zinc-200 dark:border-zinc-800 text-xs text-zinc-500 dark:text-zinc-400">
        <span>{{ $pagination['page'] * $pagination['taille'] + 1 }}–{{ min(($pagination['page'] + 1) * $pagination['taille'], $pagination['totalElements']) }} sur {{ $pagination['totalElements'] }}</span>
        <div class="flex items-center gap-2">
            @if($courante > 1)
                <a href="{{ $lien($courante - 1) }}" class="{{ $bouton }} text-zinc-700 dark:text-zinc-300 hover:bg-zinc-100 dark:hover:bg-zinc-800">Précédent</a>
            @else
                <span class="{{ $bouton }} text-zinc-300 dark:text-zinc-600 cursor-not-allowed">Précédent</span>
            @endif
            <span class="px-2 font-mono">{{ $courante }} / {{ $total }}</span>
            @if($courante < $total)
                <a href="{{ $lien($courante + 1) }}" class="{{ $bouton }} text-zinc-700 dark:text-zinc-300 hover:bg-zinc-100 dark:hover:bg-zinc-800">Suivant</a>
            @else
                <span class="{{ $bouton }} text-zinc-300 dark:text-zinc-600 cursor-not-allowed">Suivant</span>
            @endif
        </div>
    </div>
@endif
