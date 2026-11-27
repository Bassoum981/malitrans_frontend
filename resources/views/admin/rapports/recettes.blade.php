@extends('admin.layouts.app')

@section('title', 'Recettes du jour')

@use('Illuminate\Support\Carbon')

@php
    $fcfa = fn ($m) => number_format((float) $m, 0, ',', ' ') . ' FCFA';
    $jour = Carbon::parse($date)->locale('fr');
@endphp

@section('content')
    <x-page-header title="Recettes du jour" :description="ucfirst($jour->translatedFormat('l d F Y')) . ' · espèces encaissées par agent et par ligne, billets annulés exclus.'">
        <form method="GET" action="{{ route('admin.rapports.recettes') }}" class="flex items-center gap-2">
            <x-button variant="outline" size="sm" :href="route('admin.rapports.recettes', ['date' => $jour->copy()->subDay()->toDateString()])" aria-label="Jour précédent">‹</x-button>
            <label for="date-recettes" class="sr-only">Date</label>
            <input id="date-recettes" type="date" name="date" value="{{ $date }}" max="{{ now()->toDateString() }}" onchange="this.form.requestSubmit()" class="bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-800 rounded-xl px-3.5 py-2 text-zinc-900 dark:text-zinc-100 text-sm focus:outline-none focus:ring-2 focus:ring-zinc-500/15">
            @unless($jour->isToday())
                <x-button variant="outline" size="sm" :href="route('admin.rapports.recettes', ['date' => $jour->copy()->addDay()->toDateString()])" aria-label="Jour suivant">›</x-button>
            @endunless
        </form>
    </x-page-header>

    @if(! $recettes)
        <x-card><p class="text-center text-sm text-zinc-500 dark:text-zinc-400 py-6">{{ $erreur }}</p></x-card>
    @else
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
            <x-stat label="Total encaissé" :value="$fcfa($recettes['totalEncaisse'])" />
            <x-stat label="Billets" :value="$recettes['nombreBillets']" :detail="$fcfa($recettes['montantBillets'])" />
            <x-stat label="Abonnements" :value="$recettes['nombreAbonnements']" :detail="$fcfa($recettes['montantAbonnements'])" />
            <x-stat label="Billets annulés" :value="$recettes['nombreBilletsAnnules']" :detail="$fcfa($recettes['montantBilletsAnnules']) . ' retirés'" :tone="$recettes['nombreBilletsAnnules'] ? 'warning' : null" />
        </div>

        <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
            <x-table :columns="['Agent', ['Billets', 'right'], ['Abonnements', 'right'], ['Total', 'right']]">
                @forelse(collect($recettes['parAgent'] ?? [])->sortByDesc('total') as $a)
                    <tr class="hover:bg-zinc-50 dark:hover:bg-zinc-800/30 transition duration-150">
                        <td class="px-6 py-3 text-zinc-900 dark:text-zinc-200">{{ $a['agentNomComplet'] }}</td>
                        <td class="px-6 py-3 text-right font-mono tabular-nums text-zinc-700 dark:text-zinc-300">{{ $a['nombreBillets'] }} · {{ $fcfa($a['montantBillets']) }}</td>
                        <td class="px-6 py-3 text-right font-mono tabular-nums text-zinc-700 dark:text-zinc-300">{{ $a['nombreAbonnements'] }} · {{ $fcfa($a['montantAbonnements']) }}</td>
                        <td class="px-6 py-3 text-right font-mono tabular-nums font-semibold text-zinc-900 dark:text-zinc-100">{{ $fcfa($a['total']) }}</td>
                    </tr>
                @empty
                    <x-empty-row :colspan="4" title="Aucune vente ce jour" />
                @endforelse
            </x-table>

            <x-table :columns="['Ligne', ['Billets', 'right'], ['Montant', 'right']]">
                @forelse(collect($recettes['parLigne'] ?? [])->sortByDesc('montant') as $l)
                    <tr class="hover:bg-zinc-50 dark:hover:bg-zinc-800/30 transition duration-150">
                        <td class="px-6 py-3"><span class="font-mono font-medium text-zinc-900 dark:text-zinc-200">{{ $l['ligneNumero'] }}</span> <span class="text-zinc-500 dark:text-zinc-400">{{ $l['ligneNom'] }}</span></td>
                        <td class="px-6 py-3 text-right font-mono tabular-nums text-zinc-700 dark:text-zinc-300">{{ $l['nombreBillets'] }}</td>
                        <td class="px-6 py-3 text-right font-mono tabular-nums font-semibold text-zinc-900 dark:text-zinc-100">{{ $fcfa($l['montant']) }}</td>
                    </tr>
                @empty
                    <x-empty-row :colspan="3" title="Aucun billet ce jour" />
                @endforelse
            </x-table>
        </div>
    @endif
@endsection
