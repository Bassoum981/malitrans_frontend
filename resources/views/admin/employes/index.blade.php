@extends('admin.layouts.app')

@section('title', $config['pluriel'])

@use('Illuminate\Support\Carbon')
@use('Illuminate\Support\Js')

@php
    $type = $config['type'];
    [$titreColonne, $champsColonne] = $config['colonne'];
    $formatter = function (string $champ, mixed $valeur) use ($config) {
        if ($valeur === null || $valeur === '') return null;
        $def = $config['champs'][$champ] ?? [];
        if (($def['type'] ?? null) === 'date') return Carbon::parse($valeur)->format('d/m/Y');
        if (($def['type'] ?? null) === 'select') return $valeur;
        return $valeur;
    };
    $editionVide = collect(['nom', 'prenom', 'email', 'telephone', 'matricule'])->merge(array_keys($config['champs']))->mapWithKeys(fn ($c) => [$c => ''])->all();
@endphp

@section('content')
    <div x-data="{
        editModalOpen: false,
        editUrl: '',
        editNom: '',
        editData: @js($editionVide),
        openEdit(employe, url) {
            this.editData = { ...@js($editionVide), ...employe };
            this.editNom = employe.prenom + ' ' + employe.nom;
            this.editUrl = url;
            this.editModalOpen = true;
        }
    }">
        <x-page-header :title="$config['pluriel']" :description="$config['description']">
            <x-button :href="route('admin.' . $type . '.create')">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"></path></svg>
                {{ $config['nouveau'] }}
            </x-button>
        </x-page-header>

        <x-table searchable search-placeholder="Rechercher par nom, matricule, téléphone…"
                 :columns="['Matricule & nom', 'Contact', $titreColonne, 'Statut', ['Actions', 'right']]">
            @forelse($employes as $e)
                @php
                    $valeursColonne = collect($champsColonne)->map(fn ($c) => [$c, $formatter($c, $e[$c] ?? null)])->filter(fn ($v) => $v[1] !== null)->values();
                @endphp
                <tr class="hover:bg-zinc-50 dark:hover:bg-zinc-800/30 transition duration-150"
                    data-recherche="{{ implode(' ', array_filter([$e['prenom'] ?? '', $e['nom'] ?? '', $e['matricule'] ?? '', $e['email'] ?? '', $e['telephone'] ?? '', ...collect($champsColonne)->map(fn ($c) => $e[$c] ?? '')->all()])) }}">
                    <td class="px-6 py-4">
                        <div class="font-medium text-zinc-900 dark:text-zinc-200">{{ $e['prenom'] }} {{ $e['nom'] }}</div>
                        <div class="text-xs text-zinc-500 dark:text-zinc-400 font-mono mt-0.5">{{ $e['matricule'] ?? '—' }}</div>
                    </td>
                    <td class="px-6 py-4 text-zinc-700 dark:text-zinc-300">
                        <a href="mailto:{{ $e['email'] }}" class="hover:underline">{{ $e['email'] }}</a>
                        <div class="text-xs text-zinc-500 dark:text-zinc-400 mt-0.5"><a href="tel:{{ preg_replace('/\s+/', '', $e['telephone'] ?? '') }}" class="hover:underline">{{ $e['telephone'] }}</a></div>
                    </td>
                    <td class="px-6 py-4 text-zinc-700 dark:text-zinc-300">
                        @forelse($valeursColonne as $i => [$champ, $valeur])
                            @php
                                $def = $config['champs'][$champ] ?? [];
                                $expire = ($def['type'] ?? null) === 'date' && str_contains($champ, 'Expiration') && Carbon::parse($e[$champ])->isPast();
                            @endphp
                            @if($i === 0)
                                <span class="inline-block px-2 py-0.5 rounded text-xs font-medium bg-zinc-100 dark:bg-zinc-800 border border-zinc-200 dark:border-zinc-700 text-zinc-800 dark:text-zinc-200 {{ ($def['mono'] ?? false) || ($def['type'] ?? null) === 'select' ? 'font-mono' : '' }}">
                                    @if(($def['type'] ?? null) === 'select')Cat. @endif{{ $valeur }}
                                </span>
                            @else
                                <div class="text-xs mt-1 {{ $expire ? 'text-red-600 dark:text-red-400 font-medium' : 'text-zinc-500 dark:text-zinc-400' }}">
                                    {{ $def['label'] ?? $champ }} : <span class="{{ ($def['mono'] ?? false) ? 'font-mono' : '' }}">{{ $valeur }}</span>@if($expire) · expiré @endif
                                </div>
                            @endif
                        @empty
                            <span class="text-zinc-400">—</span>
                        @endforelse
                    </td>
                    <td class="px-6 py-4">@include('admin.partials.statut-compte', ['compte' => $e])</td>
                    <td class="px-6 py-4 text-right whitespace-nowrap">
                        <div class="inline-flex items-center gap-3">
                            <x-action x-on:click="openEdit({{ Js::from($e) }}, {{ Js::from(route('admin.' . $type . '.update', $e['id'])) }})">Modifier</x-action>
                            <form action="{{ route("admin.{$type}.destroy", $e['id']) }}" method="POST"
                                  data-confirm="Supprimer {{ $e['prenom'] }} {{ $e['nom'] }} ? Cette action est irréversible. Préférez la suspension pour conserver l'historique."
                                  data-confirm-title="Supprimer l'employé" data-confirm-label="Supprimer">
                                @csrf
                                @method('DELETE')
                                <x-action type="submit" variant="danger">Supprimer</x-action>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <x-empty-row :colspan="5" :title="'Aucun ' . mb_strtolower($config['libelle']) . ' enregistré'" description="Créez le premier compte pour qu'il puisse se connecter à son application."
                             icon="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z">
                    <x-button size="sm" :href="route('admin.' . $type . '.create')">{{ $config['nouveau'] }}</x-button>
                </x-empty-row>
            @endforelse
        </x-table>

        <!-- MODALE DE MODIFICATION -->
        <x-modal show="editModalOpen" width="xl">
            <x-slot:title>Modifier <span x-text="editNom"></span></x-slot:title>
            <form :action="editUrl" method="POST" class="space-y-4">
                @csrf
                @method('PUT')
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <x-input name="nom" label="Nom" required maxlength="100" x-model="editData.nom" />
                    <x-input name="prenom" label="Prénom" required maxlength="100" x-model="editData.prenom" />
                    <x-input name="email" type="email" label="Email" required x-model="editData.email" />
                    <x-input name="telephone" type="tel" label="Téléphone" required x-model="editData.telephone" />
                    <x-input name="matricule" label="Matricule" mono :required="! $config['matriculeFacultatif']" x-model="editData.matricule" />
                    @foreach($config['champs'] as $nom => $champ)
                        @include('admin.employes._champ', ['nom' => $nom, 'champ' => $champ, 'edition' => true, 'valeur' => null])
                    @endforeach
                    <x-input name="motDePasse" type="password" label="Nouveau mot de passe" minlength="6" autocomplete="new-password" placeholder="Laisser vide pour conserver l'actuel" class="sm:col-span-2" x-model="editData.motDePasse" />
                </div>
                <x-modal-actions show="editModalOpen">
                    <x-button>Mettre à jour</x-button>
                </x-modal-actions>
            </form>
        </x-modal>
    </div>
@endsection
