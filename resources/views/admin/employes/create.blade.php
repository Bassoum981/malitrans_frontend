@extends('admin.layouts.app')

@section('title', $config['nouveau'])

@php
    $type = $config['type'];
    // En cas d'erreur sur l'étape 2 uniquement, rouvrir directement cette étape.
    $champsEtape1 = ['nom', 'prenom', 'email', 'telephone', 'motDePasse', 'matricule'];
    $etapeInitiale = $errors->hasAny(array_keys($config['champs'])) && ! $errors->hasAny($champsEtape1) ? 2 : 1;
@endphp

@section('content')
    <div class="max-w-2xl mx-auto">
        <x-page-header :title="$config['nouveau']" description="Renseignez les informations en deux étapes." :back="route('admin.' . $type . '.index')" />

        <form action="{{ route('admin.' . $type . '.store') }}" method="POST" novalidate
              x-data="formulaireEtapes(2, {{ $etapeInitiale }})" @submit="verifier($event)">
            @csrf
            <x-stepper :etapes="['Identité & accès', $config['etape2']]" />

            <x-card>
                <!-- ÉTAPE 1 -->
                <div data-etape="1" x-show="etape === 1" class="space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <x-input name="nom" label="Nom" required maxlength="100" autocomplete="family-name" />
                        <x-input name="prenom" label="Prénom" required maxlength="100" autocomplete="given-name" />
                        <x-input name="email" type="email" label="Email" required maxlength="150" autocomplete="off" />
                        <x-input name="telephone" type="tel" label="Téléphone" required maxlength="30" placeholder="+223 70 00 00 00" />
                        <x-input name="motDePasse" type="password" label="Mot de passe provisoire" required minlength="6" autocomplete="new-password" hint="6 caractères minimum, à communiquer à l'employé." />
                        <x-input name="matricule" label="Matricule" :value="$auto['matricule']" mono hint="Généré automatiquement, modifiable." />
                    </div>
                    <div class="flex justify-end pt-4 border-t border-zinc-200 dark:border-zinc-800 mt-6">
                        <x-button type="button" @click="suivant()">
                            Continuer
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3"></path></svg>
                        </x-button>
                    </div>
                </div>

                <!-- ÉTAPE 2 -->
                <div data-etape="2" x-show="etape === 2" x-cloak class="space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        @foreach($config['champs'] as $nom => $champ)
                            @include('admin.employes._champ', ['nom' => $nom, 'champ' => $champ, 'edition' => false, 'valeur' => $auto[$nom] ?? null])
                        @endforeach
                    </div>
                    <div class="flex items-center justify-between pt-4 border-t border-zinc-200 dark:border-zinc-800 mt-6">
                        <x-button type="button" variant="secondary" @click="precedent()">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
                            Précédent
                        </x-button>
                        <x-button>Créer le {{ mb_strtolower($config['libelle']) }}</x-button>
                    </div>
                </div>
            </x-card>
        </form>
    </div>
@endsection
