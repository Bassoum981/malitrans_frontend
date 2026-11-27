@extends('admin.layouts.app')

@section('title', 'Services & versements')

@use('App\Support\Statuts')
@use('Illuminate\Support\Carbon')
@use('Illuminate\Support\Js')

@php
    $fcfa = fn ($m, $signe = false) => ($signe && $m > 0 ? '+' : '') . number_format((float) $m, 0, ',', ' ') . ' FCFA';
    $heure = fn ($d) => $d ? Carbon::parse($d)->format('d/m H:i') : '—';
    $descriptions = [
        'OUVERT' => 'Receveurs en service : ventes en cours. Un service oublié peut être clôturé ici.',
        'CLOTURE' => 'Services clôturés dont les espèces n’ont pas encore été remises à la caisse.',
        'VERSE' => 'Versements reçus, avec les écarts de caisse et leur justification.',
    ];
    $vides = ['OUVERT' => 'Aucun receveur en service', 'CLOTURE' => 'Aucun versement en attente', 'VERSE' => 'Aucun versement enregistré'];
@endphp

@section('content')
    <div x-data="versement()">
        <x-page-header title="Services & versements" :description="$descriptions[$statut]" />

        <nav class="flex items-center gap-1 mb-6 border-b border-zinc-200 dark:border-zinc-800 overflow-x-auto" aria-label="Statut des services">
            @foreach(Statuts::SERVICE as $valeur => [$libelle])
                <a href="{{ route('admin.caisse.services.index', ['statut' => $valeur]) }}" @if($statut === $valeur) aria-current="page" @endif
                   class="px-4 py-2.5 -mb-px text-sm font-medium border-b-2 whitespace-nowrap transition {{ $statut === $valeur ? 'border-zinc-900 dark:border-zinc-100 text-zinc-900 dark:text-zinc-100' : 'border-transparent text-zinc-500 dark:text-zinc-400 hover:text-zinc-900 dark:hover:text-zinc-200' }}">
                    {{ $libelle }}
                </a>
            @endforeach
        </nav>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
            <x-stat label="Services" :value="$totaux['nombre']" />
            <x-stat :label="$statut === 'VERSE' ? 'Montant attendu' : ($statut === 'CLOTURE' ? 'Espèces à recevoir' : 'Encaissé en cours')" :value="$fcfa($totaux['encaisse'])"
                    :tone="$statut === 'CLOTURE' && $totaux['encaisse'] > 0 ? 'warning' : null" />
            <x-stat label="Écarts cumulés" :value="$statut === 'VERSE' ? $fcfa($totaux['ecarts'], true) : '—'" :tone="$totaux['ecarts'] < 0 ? 'danger' : null" />
        </div>

        <x-table searchable search-placeholder="Rechercher un receveur…" :columns="array_values(array_filter(['Receveur', 'Service', ['Ventes', 'right'], ['Encaissé', 'right'], $statut === 'VERSE' ? 'Remis / écart' : null, ['Action', 'right']]))">
            @forelse($services as $s)
                <tr class="hover:bg-zinc-50 dark:hover:bg-zinc-800/30 transition duration-150" data-recherche="{{ $s['receveurNomComplet'] }} {{ $s['id'] }}">
                    <td class="px-6 py-4">
                        <a href="{{ route('admin.caisse.services.show', $s['id']) }}" class="font-medium text-zinc-900 dark:text-zinc-200 hover:underline">{{ $s['receveurNomComplet'] }}</a>
                        <div class="text-xs text-zinc-500 dark:text-zinc-400 font-mono mt-0.5">Service #{{ $s['id'] }}</div>
                    </td>
                    <td class="px-6 py-4 text-zinc-700 dark:text-zinc-300 font-mono text-xs">
                        <div>Ouvert {{ $heure($s['ouvertLe']) }}</div>
                        <div class="text-zinc-500 dark:text-zinc-400 mt-0.5">Clôturé {{ $heure($s['clotureLe'] ?? null) }}</div>
                    </td>
                    <td class="px-6 py-4 text-right text-zinc-700 dark:text-zinc-300 font-mono tabular-nums">{{ $s['nombreVentes'] }}</td>
                    <td class="px-6 py-4 text-right font-medium text-zinc-900 dark:text-zinc-200 font-mono tabular-nums">{{ $fcfa($s['montantEncaisse']) }}</td>
                    @if($statut === 'VERSE')
                        <td class="px-6 py-4">
                            <div class="font-mono tabular-nums text-zinc-900 dark:text-zinc-200">{{ $fcfa($s['montantRemis'] ?? 0) }}</div>
                            <div class="text-xs font-mono mt-0.5 {{ ($s['ecart'] ?? 0) != 0 ? 'text-amber-700 dark:text-amber-400' : 'text-emerald-700 dark:text-emerald-400' }}">
                                {{ ($s['ecart'] ?? 0) != 0 ? $fcfa($s['ecart'], true) : 'Sans écart' }}
                            </div>
                            @if(!empty($s['commentaire']))
                                <div class="text-[11px] text-zinc-500 dark:text-zinc-400 mt-0.5 max-w-56 truncate" title="{{ $s['commentaire'] }}">{{ $s['commentaire'] }}</div>
                            @endif
                        </td>
                    @endif
                    <td class="px-6 py-4 text-right whitespace-nowrap">
                        @switch($s['statut'])
                            @case('CLOTURE')
                                <x-button size="sm" type="button" x-on:click="ouvrirVersement({{ Js::from(route('admin.caisse.services.versement', $s['id'])) }}, {{ Js::from($s['receveurNomComplet']) }}, {{ (float) $s['montantEncaisse'] }})">Recevoir</x-button>
                                @break
                            @case('OUVERT')
                                <form action="{{ route('admin.caisse.services.cloturer', $s['id']) }}" method="POST"
                                      data-confirm="Synchronisez d'abord le terminal de {{ $s['receveurNomComplet'] }} : une vente synchronisée après le versement sera signalée en anomalie."
                                      data-confirm-title="Clôturer le service" data-confirm-label="Clôturer" data-confirm-variant="neutre">
                                    @csrf
                                    <x-action type="submit">Clôturer</x-action>
                                </form>
                                @break
                            @default
                                <x-action :href="route('admin.caisse.services.show', $s['id'])">Détail</x-action>
                        @endswitch
                    </td>
                </tr>
            @empty
                <x-empty-row :colspan="$statut === 'VERSE' ? 6 : 5" :title="$vides[$statut]" icon="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" />
            @endforelse
        </x-table>

        @include('admin.caisse.services._modale-versement')
    </div>
@endsection
