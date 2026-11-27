@extends('admin.layouts.app')

@section('title', 'Service #' . $service['id'])

@use('App\Support\Statuts')
@use('Illuminate\Support\Carbon')
@use('Illuminate\Support\Js')

@php
    $fcfa = fn ($m, $signe = false) => ($signe && $m > 0 ? '+' : '') . number_format((float) $m, 0, ',', ' ') . ' FCFA';
    $dateHeure = fn ($d) => $d ? Carbon::parse($d)->format('d/m/Y H:i') : '—';
    $ecart = (float) ($service['ecart'] ?? 0);
    $ligne = fn ($libelle, $valeur, $classe = 'text-zinc-900 dark:text-zinc-200') => "<div class=\"flex justify-between gap-4\"><dt class=\"text-zinc-500 dark:text-zinc-400\">{$libelle}</dt><dd class=\"font-mono tabular-nums {$classe}\">" . e($valeur) . '</dd></div>';
@endphp

@section('content')
    <div class="max-w-3xl mx-auto" x-data="versement()">
        <x-page-header :title="'Service #' . $service['id'] . ' · ' . $service['receveurNomComplet']" :back="route('admin.caisse.services.index', ['statut' => $service['statut']])">
            <x-slot:meta><div class="mt-2"><x-badge :enum="Statuts::SERVICE" :value="$service['statut']" /></div></x-slot:meta>
        </x-page-header>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
            <x-card title="Service">
                <dl class="space-y-3 text-sm">
                    {!! $ligne('Ouverture', $dateHeure($service['ouvertLe'])) !!}
                    {!! $ligne('Clôture', $dateHeure($service['clotureLe'] ?? null)) !!}
                    {!! $ligne('Ventes', $service['nombreVentes']) !!}
                    <div class="pt-3 border-t border-zinc-200 dark:border-zinc-800">{!! $ligne('Encaissé (hors annulés)', $fcfa($service['montantEncaisse']), 'font-semibold text-zinc-900 dark:text-zinc-100') !!}</div>
                </dl>
            </x-card>

            <x-card title="Versement">
                @if($service['statut'] === 'VERSE')
                    <dl class="space-y-3 text-sm">
                        {!! $ligne('Montant remis', $fcfa($service['montantRemis'] ?? 0)) !!}
                        {!! $ligne('Écart', $ecart != 0 ? $fcfa($ecart, true) : 'Sans écart', 'font-semibold ' . ($ecart != 0 ? 'text-amber-700 dark:text-amber-400' : 'text-emerald-700 dark:text-emerald-400')) !!}
                        <div class="flex justify-between gap-4"><dt class="text-zinc-500 dark:text-zinc-400">Reçu par</dt><dd class="text-zinc-900 dark:text-zinc-200">{{ $service['recuParNomComplet'] ?? '—' }}</dd></div>
                        {!! $ligne('Le', $dateHeure($service['dateVersement'] ?? null)) !!}
                        @if(!empty($service['commentaire']))
                            <div class="pt-3 border-t border-zinc-200 dark:border-zinc-800">
                                <dt class="text-zinc-500 dark:text-zinc-400 mb-1">Commentaire</dt>
                                <dd class="text-zinc-900 dark:text-zinc-200">{{ $service['commentaire'] }}</dd>
                            </div>
                        @endif
                    </dl>
                @elseif($service['statut'] === 'CLOTURE')
                    <p class="text-sm text-zinc-500 dark:text-zinc-400 mb-4">Les espèces n'ont pas encore été remises.</p>
                    <x-button type="button" x-on:click="ouvrirVersement({{ Js::from(route('admin.caisse.services.versement', $service['id'])) }}, {{ Js::from($service['receveurNomComplet']) }}, {{ (float) $service['montantEncaisse'] }})">Recevoir le versement</x-button>
                @else
                    <p class="text-sm text-zinc-500 dark:text-zinc-400 mb-4">Service en cours : le receveur doit synchroniser son terminal puis clôturer.</p>
                    <form action="{{ route('admin.caisse.services.cloturer', $service['id']) }}" method="POST"
                          data-confirm="Synchronisez d'abord le terminal du receveur : une vente synchronisée après le versement sera signalée en anomalie."
                          data-confirm-title="Clôturer le service" data-confirm-label="Clôturer" data-confirm-variant="neutre">
                        @csrf
                        <x-button variant="secondary">Clôturer le service</x-button>
                    </form>
                @endif
            </x-card>
        </div>

        @include('admin.caisse.services._modale-versement')
    </div>
@endsection
