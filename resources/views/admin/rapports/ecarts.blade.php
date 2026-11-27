@extends('admin.layouts.app')

@section('title', 'Écarts de caisse')

@use('Illuminate\Support\Carbon')

@php
    $fcfa = fn ($m, $signe = false) => ($signe && $m > 0 ? '+' : '') . number_format((float) $m, 0, ',', ' ') . ' FCFA';
    $total = collect($ecarts)->sum('ecart');
    $manquants = collect($ecarts)->where('ecart', '<', 0)->sum('ecart');
@endphp

@section('content')
    <x-page-header title="Écarts de caisse" description="Versements dont le montant remis diffère du montant attendu, avec leur justification." />

    @include('admin.rapports._periode', ['route' => 'admin.rapports.ecarts'])

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
        <x-stat label="Versements avec écart" :value="count($ecarts)" />
        <x-stat label="Manquants cumulés" :value="$fcfa($manquants)" :tone="$manquants < 0 ? 'danger' : null" />
        <x-stat label="Solde net" :value="$fcfa($total, true)" :tone="$total < 0 ? 'danger' : null" />
    </div>

    <x-table searchable search-placeholder="Rechercher un receveur ou un commentaire…" :columns="['Versement', 'Receveur', ['Attendu', 'right'], ['Remis', 'right'], ['Écart', 'right'], 'Commentaire']">
        @forelse($ecarts as $e)
            <tr class="hover:bg-zinc-50 dark:hover:bg-zinc-800/30 transition duration-150" data-recherche="{{ $e['receveurNomComplet'] }} {{ $e['commentaire'] ?? '' }} {{ $e['recuParNomComplet'] ?? '' }}">
                <td class="px-6 py-4">
                    <a href="{{ route('admin.caisse.services.show', $e['serviceId']) }}" class="font-mono text-zinc-900 dark:text-zinc-200 hover:underline">{{ !empty($e['dateVersement']) ? Carbon::parse($e['dateVersement'])->format('d/m/Y H:i') : '—' }}</a>
                    <div class="text-xs text-zinc-500 dark:text-zinc-400 mt-0.5">Reçu par {{ $e['recuParNomComplet'] ?? '—' }}</div>
                </td>
                <td class="px-6 py-4 text-zinc-700 dark:text-zinc-300">{{ $e['receveurNomComplet'] }}</td>
                <td class="px-6 py-4 text-right font-mono tabular-nums text-zinc-700 dark:text-zinc-300">{{ $fcfa($e['montantAttendu']) }}</td>
                <td class="px-6 py-4 text-right font-mono tabular-nums text-zinc-700 dark:text-zinc-300">{{ $fcfa($e['montantRemis']) }}</td>
                <td class="px-6 py-4 text-right font-mono tabular-nums font-semibold {{ $e['ecart'] < 0 ? 'text-red-600 dark:text-red-400' : 'text-amber-700 dark:text-amber-400' }}">{{ $fcfa($e['ecart'], true) }}</td>
                <td class="px-6 py-4 text-zinc-600 dark:text-zinc-400 max-w-72">{{ $e['commentaire'] ?? '—' }}</td>
            </tr>
        @empty
            <x-empty-row :colspan="6" title="Aucun écart sur la période" description="Toutes les caisses versées étaient justes." icon="M5 13l4 4L19 7" />
        @endforelse
    </x-table>
@endsection
