@extends('admin.layouts.app')

@section('title', $passager['prenom'] . ' ' . $passager['nom'])

@use('App\Support\Statuts')
@use('Illuminate\Support\Carbon')

@php
    $fcfa = fn ($m) => number_format((float) $m, 0, ',', ' ') . ' FCFA';
    $actif = ($passager['statut'] ?? 'ACTIF') === 'ACTIF';
    $abonnementEnCours = collect($abonnements)->first(fn ($t) => ($t['statut'] ?? null) === 'ACTIF' && ($t['valideActuellement'] ?? true));
@endphp

@section('content')
    <div x-data="Object.assign(qrAbonnement(), { editModalOpen: {{ $errors->hasAny(['nom', 'prenom', 'email', 'telephone', 'adresse', 'motDePasse']) ? 'true' : 'false' }} })">
        <x-page-header :title="$passager['prenom'] . ' ' . $passager['nom']" :back="route('admin.passagers.index')" back-label="Passagers">
            <x-slot:meta>
                <p class="text-zinc-500 dark:text-zinc-400 text-sm mt-1">
                    <a href="mailto:{{ $passager['email'] }}" class="hover:underline">{{ $passager['email'] }}</a> ·
                    <a href="tel:{{ preg_replace('/\s+/', '', $passager['telephone']) }}" class="hover:underline">{{ $passager['telephone'] }}</a>{{ !empty($passager['adresse']) ? ' · ' . $passager['adresse'] : '' }}
                </p>
                <div class="mt-2">@include('admin.partials.statut-compte', ['compte' => $passager])</div>
            </x-slot:meta>
            <x-button variant="secondary" type="button" @click="editModalOpen = true">Modifier</x-button>
            <form action="{{ route('admin.passagers.destroy', $passager['id']) }}" method="POST"
                  data-confirm="Supprimer définitivement le compte de {{ $passager['prenom'] }} {{ $passager['nom'] }} ? Préférez la suspension pour conserver l'historique."
                  data-confirm-title="Supprimer le compte" data-confirm-label="Supprimer">
                @csrf
                @method('DELETE')
                <x-button variant="danger-ghost">Supprimer</x-button>
            </form>
        </x-page-header>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
            <x-stat label="Abonnement en cours" :value="$abonnementEnCours ? $abonnementEnCours['codeTitre'] : 'Aucun'"
                    :detail="$abonnementEnCours ? 'Jusqu\'au ' . Carbon::parse($abonnementEnCours['dateFin'])->format('d/m/Y') : null" />
            <x-stat label="Abonnements achetés" :value="count($abonnements)" :detail="$fcfa(collect($abonnements)->sum('montantPaye'))" />
            <x-stat label="Billets à son nom" :value="count($billets)" :detail="$fcfa(collect($billets)->where('statut', 'VALIDE')->sum('montantPaye'))" />
        </div>

        <!-- Abonnements -->
        <x-card title="Abonnements" description="Un renouvellement commence à la fin de l'abonnement en cours." :padding="false" class="mb-6">
            <x-slot:actions>
                @if($offreActive && $actif)
                    <form action="{{ route('admin.billetterie.titres.store') }}" method="POST"
                          data-confirm="Encaisser {{ $fcfa($offreActive['prix']) }} en espèces et souscrire « {{ $offreActive['libelle'] }} » pour {{ $passager['prenom'] }} {{ $passager['nom'] }} ?"
                          data-confirm-title="{{ count($abonnements) ? 'Renouveler l\'abonnement' : 'Souscrire un abonnement' }}" data-confirm-label="Encaisser et souscrire" data-confirm-variant="neutre">
                        @csrf
                        <input type="hidden" name="passagerId" value="{{ $passager['id'] }}">
                        <x-button size="sm">{{ count($abonnements) ? 'Renouveler' : 'Souscrire' }} · {{ $offreActive['libelle'] }} · {{ $fcfa($offreActive['prix']) }}</x-button>
                    </form>
                @elseif(! $offreActive)
                    <x-action variant="strong" :href="route('admin.billetterie.offres.index')" class="text-amber-700! dark:text-amber-400!">Aucune offre active</x-action>
                @else
                    <span class="text-xs text-zinc-500">Compte non actif : souscription impossible.</span>
                @endif
            </x-slot:actions>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                    <tr class="border-b border-zinc-200 dark:border-zinc-800 text-zinc-500 dark:text-zinc-400 text-xs uppercase tracking-wider bg-zinc-50 dark:bg-zinc-950/60">
                        <th scope="col" class="px-6 py-4 font-medium">Code</th>
                        <th scope="col" class="px-6 py-4 font-medium">Validité</th>
                        <th scope="col" class="px-6 py-4 font-medium text-right">Montant</th>
                        <th scope="col" class="px-6 py-4 font-medium">Statut</th>
                        <th scope="col" class="px-6 py-4 text-right font-medium">Actions</th>
                    </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800/80 text-sm">
                    @forelse($abonnements as $t)
                        @include('admin.billetterie.titres._ligne', ['t' => $t, 'avecPassager' => false])
                    @empty
                        <x-empty-row :colspan="5" title="Aucun abonnement" description="Souscrivez-en un avec le bouton ci-dessus." icon="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
                    @endforelse
                    </tbody>
                </table>
            </div>
        </x-card>

        <!-- Billets -->
        <x-table :columns="['N° billet', 'Trajet', ['Montant', 'right'], 'Statut']">
            @forelse($billets as $b)
                <tr class="hover:bg-zinc-50 dark:hover:bg-zinc-800/30 transition duration-150">
                    <td class="px-6 py-4 font-mono text-zinc-900 dark:text-zinc-200">{{ $b['numeroBillet'] }}</td>
                    <td class="px-6 py-4 text-zinc-700 dark:text-zinc-300">
                        <a href="{{ route('admin.billetterie.billets.index', ['date' => $b['dateTrajet'] ?? null, 'affectationId' => $b['affectationId'] ?? null]) }}" class="hover:underline">
                            {{ !empty($b['dateTrajet']) ? Carbon::parse($b['dateTrajet'])->format('d/m/Y') : '' }} {{ substr($b['heureDebut'] ?? '', 0, 5) }} · {{ $b['ligneNumero'] ?? '' }}
                        </a>
                    </td>
                    <td class="px-6 py-4 text-right font-medium font-mono tabular-nums text-zinc-900 dark:text-zinc-200">{{ $fcfa($b['montantPaye'] ?? 0) }}</td>
                    <td class="px-6 py-4"><x-badge :enum="Statuts::BILLET" :value="$b['statut'] ?? null" /></td>
                </tr>
            @empty
                <x-empty-row :colspan="4" title="Aucun billet rattaché" description="Un billet est rattaché au compte quand le passager le présente à l'achat à bord." icon="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z" />
            @endforelse
        </x-table>

        @include('admin.billetterie.titres._modale-qr')

        <x-modal show="editModalOpen" title="Modifier le compte" width="xl">
            <form action="{{ route('admin.passagers.update', $passager['id']) }}" method="POST" class="space-y-4">
                @csrf
                @method('PUT')
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <x-input name="nom" label="Nom" required :value="$passager['nom']" />
                    <x-input name="prenom" label="Prénom" required :value="$passager['prenom']" />
                    <x-input name="email" type="email" label="Email" required :value="$passager['email']" />
                    <x-input name="telephone" type="tel" label="Téléphone" required :value="$passager['telephone']" />
                    <x-input name="adresse" label="Adresse" maxlength="255" :value="$passager['adresse'] ?? ''" />
                    <x-input name="motDePasse" type="password" label="Nouveau mot de passe" minlength="6" autocomplete="new-password" placeholder="Laisser vide pour conserver l'actuel" />
                </div>
                <x-modal-actions show="editModalOpen"><x-button>Mettre à jour</x-button></x-modal-actions>
            </form>
        </x-modal>
    </div>
@endsection
