@extends('admin.layouts.app')

@section('title', 'Billets ponctuels')

@use('App\Support\Statuts')
@use('Illuminate\Support\Carbon')
@use('Illuminate\Support\Js')

@php $fcfa = fn ($m) => number_format((float) $m, 0, ',', ' ') . ' FCFA'; @endphp

@section('content')
    <div x-data="{ annulerModalOpen: false, annulerUrl: '', annulerNumero: '' }">
        <x-page-header title="Billets ponctuels" description="Billets vendus à bord par les receveurs (espèces), consultés par trajet. Une erreur de vente se corrige par annulation." />

        <form method="GET" action="{{ route('admin.billetterie.billets.index') }}" class="bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-800 rounded-2xl p-4 shadow-sm mb-6 flex flex-col sm:flex-row sm:items-end gap-4">
            <x-input name="date" type="date" label="Date" :value="$date" :max="now()->toDateString()" class="sm:w-48" onchange="this.form.affectationId.value = ''; this.form.requestSubmit()" />
            <x-select name="affectationId" label="Trajet" class="flex-1" onchange="this.form.requestSubmit()"
                      :placeholder="count($trajets) ? 'Sélectionner un trajet (' . count($trajets) . ' ce jour)' : 'Aucun trajet ce jour'">
                @foreach($trajets as $t)
                    <option value="{{ $t['id'] }}" @selected($trajetId === $t['id'])>
                        {{ substr($t['heureDebut'], 0, 5) }}–{{ substr($t['heureFin'], 0, 5) }} · {{ $t['numeroLigne'] ?? '' }} {{ $t['nomLigne'] ?? '' }} · {{ $t['numeroBusVehicule'] ?? '' }} · {{ Statuts::libelle(Statuts::TRAJET, $t['statut'] ?? null) }}
                    </option>
                @endforeach
            </x-select>
            <noscript><x-button>Afficher</x-button></noscript>
        </form>

        @if($trajet)
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
                <x-stat label="Billets valides" :value="$synthese['valides']" />
                <x-stat label="Encaissé (hors annulés)" :value="$fcfa($synthese['montant'])" />
                <x-stat label="Annulés" :value="$synthese['annules']" :tone="$synthese['annules'] ? 'warning' : null" />
                <x-stat label="Vendus hors ligne" :value="$synthese['horsLigne']" />
            </div>
        @endif

        <x-table :searchable="count($billets) > 0" search-placeholder="Rechercher un numéro de billet ou un passager…" :columns="['N° billet', 'Émission', 'Passager', ['Montant', 'right'], 'Statut', ['Action', 'right']]">
            @forelse($billets as $b)
                <tr class="hover:bg-zinc-50 dark:hover:bg-zinc-800/30 transition duration-150" data-recherche="{{ $b['numeroBillet'] }} {{ $b['passagerNomComplet'] ?? '' }} {{ $b['referencePaiement'] ?? '' }}">
                    <td class="px-6 py-4">
                        <div class="font-medium font-mono text-zinc-900 dark:text-zinc-200">{{ $b['numeroBillet'] }}</div>
                        <div class="text-xs text-zinc-500 dark:text-zinc-400 font-mono mt-0.5">{{ $b['referencePaiement'] ?? '' }}</div>
                    </td>
                    <td class="px-6 py-4 text-zinc-700 dark:text-zinc-300">
                        <span class="font-mono">{{ !empty($b['dateEmission']) ? Carbon::parse($b['dateEmission'])->format('H:i') : '—' }}</span>
                        @if(!empty($b['horsLigne']))
                            <span class="ml-1 px-1.5 py-0.5 rounded text-[10px] font-medium bg-zinc-100 dark:bg-zinc-800 text-zinc-600 dark:text-zinc-400 border border-zinc-200 dark:border-zinc-700">Hors ligne</span>
                        @endif
                    </td>
                    <td class="px-6 py-4 text-zinc-700 dark:text-zinc-300">
                        @if(!empty($b['passagerId']))
                            <a href="{{ route('admin.passagers.show', $b['passagerId']) }}" class="hover:underline">{{ $b['passagerNomComplet'] }}</a>
                        @else
                            <span class="text-zinc-500">{{ $b['passagerNomComplet'] ?? 'Passager ponctuel' }}</span>
                        @endif
                    </td>
                    <td class="px-6 py-4 text-right font-medium font-mono tabular-nums text-zinc-900 dark:text-zinc-200">{{ $fcfa($b['montantPaye'] ?? 0) }}</td>
                    <td class="px-6 py-4">
                        <x-badge :enum="Statuts::BILLET" :value="$b['statut'] ?? null" />
                        @if(!empty($b['motifAnnulation']))
                            <div class="text-[11px] text-zinc-500 dark:text-zinc-400 mt-1 max-w-48 truncate" title="{{ $b['motifAnnulation'] }}">{{ $b['motifAnnulation'] }}</div>
                        @endif
                    </td>
                    <td class="px-6 py-4 text-right">
                        @if(($b['statut'] ?? null) === 'VALIDE')
                            <x-action variant="danger" x-on:click="annulerModalOpen = true; annulerUrl = {{ Js::from(route('admin.billetterie.billets.annuler', $b['id'])) }}; annulerNumero = {{ Js::from($b['numeroBillet']) }}">Annuler</x-action>
                        @else
                            <span class="text-xs text-zinc-400">—</span>
                        @endif
                    </td>
                </tr>
            @empty
                @if($trajet)
                    <x-empty-row :colspan="6" title="Aucun billet vendu sur ce trajet" description="Les ventes hors ligne apparaissent après la synchronisation du terminal du receveur." icon="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z" />
                @else
                    <x-empty-row :colspan="6" title="Choisissez une date puis un trajet" description="Les billets sont rattachés à un trajet : sélectionnez-le pour afficher ses ventes." icon="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                @endif
            @endforelse
        </x-table>

        <x-modal show="annulerModalOpen" description="Le billet n'est pas supprimé : une contre-écriture est enregistrée et le montant est retiré de la caisse du receveur. Impossible une fois les espèces du service versées.">
            <x-slot:title>Annuler le billet <span class="font-mono" x-text="annulerNumero"></span></x-slot:title>
            <form :action="annulerUrl" method="POST" class="space-y-4">
                @csrf
                <x-input name="motif" label="Motif de l'annulation" required maxlength="255" placeholder="Ex : Double vente par erreur" autocomplete="off" />
                <x-modal-actions show="annulerModalOpen" annuler="Fermer"><x-button variant="danger">Annuler le billet</x-button></x-modal-actions>
            </form>
        </x-modal>
    </div>
@endsection
