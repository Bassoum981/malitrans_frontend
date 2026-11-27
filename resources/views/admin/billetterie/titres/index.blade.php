@extends('admin.layouts.app')

@section('title', 'Abonnements')

@use('App\Support\Statuts')

@php $fcfa = fn ($m) => number_format((float) $m, 0, ',', ' ') . ' FCFA'; @endphp

@section('content')
    <div x-data="qrAbonnement()">
        <x-page-header title="Abonnements" description="Vendus en agence, en espèces. Un renouvellement commence à la fin de l'abonnement en cours.">
            <x-button variant="outline" :href="route('admin.billetterie.offres.index')">Offres d'abonnement</x-button>
        </x-page-header>

        <!-- Souscription -->
        <x-card class="mb-6">
            @if($offreActive)
                <form action="{{ route('admin.billetterie.titres.store') }}" method="POST" class="flex flex-col lg:flex-row lg:items-start gap-5"
                      data-confirm="Encaisser {{ $fcfa($offreActive['prix']) }} en espèces et souscrire « {{ $offreActive['libelle'] }} » pour ce passager ?"
                      data-confirm-title="Confirmer la souscription" data-confirm-label="Encaisser et souscrire" data-confirm-variant="neutre"
                      x-data="{ passager: @js((string) old('passagerId', '')) }">
                    @csrf
                    <div class="lg:w-64 shrink-0 rounded-xl bg-zinc-50 dark:bg-zinc-950/60 border border-zinc-200 dark:border-zinc-800 px-4 py-3">
                        <div class="text-[11px] uppercase tracking-wider text-zinc-500 dark:text-zinc-400">Offre active</div>
                        <div class="font-semibold text-zinc-900 dark:text-zinc-100 mt-1">{{ $offreActive['libelle'] }}</div>
                        <div class="text-sm text-zinc-600 dark:text-zinc-400 font-mono">{{ $fcfa($offreActive['prix']) }} · {{ $offreActive['dureeJours'] }} j</div>
                    </div>
                    <div class="flex-1">
                        <x-select name="passagerId" label="Passager" required placeholder="Sélectionner un passager" x-model="passager">
                            @foreach($passagers as $p)
                                <option value="{{ $p['id'] }}" @disabled(($p['statut'] ?? 'ACTIF') !== 'ACTIF')>
                                    {{ $p['prenom'] }} {{ $p['nom'] }} · {{ $p['telephone'] }}{{ ($p['statut'] ?? 'ACTIF') !== 'ACTIF' ? ' (' . Statuts::libelle(Statuts::UTILISATEUR, $p['statut']) . ')' : '' }}
                                </option>
                            @endforeach
                        </x-select>
                        <p class="mt-1 text-[11px] text-zinc-400 dark:text-zinc-500">
                            Passager absent de la liste ? <a href="{{ route('admin.passagers.index') }}" class="underline hover:text-zinc-700 dark:hover:text-zinc-300">Créez son compte</a>, puis souscrivez depuis sa fiche.
                        </p>
                    </div>
                    <x-button class="lg:mt-6" x-bind:disabled="!passager">Souscrire · {{ $fcfa($offreActive['prix']) }}</x-button>
                </form>
            @else
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-sm">
                    <span class="text-amber-700 dark:text-amber-400">Aucune offre d'abonnement active : la souscription est impossible.</span>
                    <x-button size="sm" :href="route('admin.billetterie.offres.index')">Activer une offre</x-button>
                </div>
            @endif
        </x-card>

        <x-table searchable search-placeholder="Rechercher un code ou un passager (page courante)…" :columns="['Code', 'Passager', 'Validité', ['Montant', 'right'], 'Statut', ['Actions', 'right']]">
            @forelse($titresTransport as $t)
                @include('admin.billetterie.titres._ligne', ['t' => $t])
            @empty
                <x-empty-row :colspan="6" title="Aucun abonnement souscrit" description="Les abonnements vendus en agence apparaîtront ici." icon="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
            @endforelse
            <x-slot:footer>@include('admin.partials.pagination', ['pagination' => $pagination])</x-slot:footer>
        </x-table>

        @include('admin.billetterie.titres._modale-qr')
    </div>
@endsection
