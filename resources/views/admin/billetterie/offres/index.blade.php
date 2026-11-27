@extends('admin.layouts.app')

@section('title', 'Offres d’abonnement')

@use('Illuminate\Support\Carbon')
@use('Illuminate\Support\Js')

@php $fcfa = fn ($m) => number_format((float) $m, 0, ',', ' ') . ' FCFA'; @endphp

@section('content')
    <div x-data="{
        editModalOpen: false,
        editUrl: '',
        editData: { libelle: '', prix: '', dureeJours: '', actif: false },
        openEdit(offre, url) {
            this.editData = { ...offre, actif: !!offre.actif };
            this.editUrl = url;
            this.editModalOpen = true;
        }
    }">
        <x-page-header title="Offres d'abonnement" description="Une seule offre est vendue à la fois : en activer une désactive automatiquement les autres." :back="route('admin.billetterie.titres.index')" back-label="Abonnements" />

        <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
            <div class="xl:col-span-2">
                <x-table :columns="['Offre', ['Prix', 'right'], 'Durée', 'État', ['Actions', 'right']]">
                    @forelse($offres as $o)
                        <tr class="hover:bg-zinc-50 dark:hover:bg-zinc-800/30 transition duration-150">
                            <td class="px-6 py-4">
                                <div class="font-medium text-zinc-900 dark:text-zinc-200">{{ $o['libelle'] }}</div>
                                @if(!empty($o['dateModification']))
                                    <div class="text-xs text-zinc-500 dark:text-zinc-400 mt-0.5">Modifiée le {{ Carbon::parse($o['dateModification'])->format('d/m/Y H:i') }}</div>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-right font-medium font-mono tabular-nums text-zinc-900 dark:text-zinc-200">{{ $fcfa($o['prix']) }}</td>
                            <td class="px-6 py-4 text-zinc-700 dark:text-zinc-300">{{ $o['dureeJours'] }} jours</td>
                            <td class="px-6 py-4">
                                @if(!empty($o['actif']))
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs font-medium border bg-emerald-50 dark:bg-emerald-500/10 text-emerald-700 dark:text-emerald-400 border-emerald-200 dark:border-emerald-500/20">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500" aria-hidden="true"></span>En vente
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-md text-xs font-medium border bg-zinc-100 dark:bg-zinc-800 text-zinc-600 dark:text-zinc-400 border-zinc-200 dark:border-zinc-700">Inactive</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-3">
                                    @empty($o['actif'])
                                        <form action="{{ route('admin.billetterie.offres.update', $o['id']) }}" method="POST"
                                              data-confirm="« {{ $o['libelle'] }} » sera la seule offre vendue en agence ({{ $fcfa($o['prix']) }}). L'offre actuelle sera désactivée."
                                              data-confirm-title="Activer l'offre" data-confirm-label="Activer" data-confirm-variant="neutre">
                                            @csrf
                                            @method('PUT')
                                            <input type="hidden" name="libelle" value="{{ $o['libelle'] }}">
                                            <input type="hidden" name="prix" value="{{ $o['prix'] }}">
                                            <input type="hidden" name="dureeJours" value="{{ $o['dureeJours'] }}">
                                            <input type="hidden" name="actif" value="1">
                                            <x-action type="submit" variant="strong">Activer</x-action>
                                        </form>
                                    @endempty
                                    <x-action x-on:click="openEdit({{ Js::from($o) }}, {{ Js::from(route('admin.billetterie.offres.update', $o['id'])) }})">Modifier</x-action>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <x-empty-row :colspan="5" title="Aucune offre définie" description="Créez la première offre pour pouvoir vendre des abonnements." icon="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z" />
                    @endforelse
                </x-table>
            </div>

            <x-card title="Nouvelle offre" class="h-fit">
                <form action="{{ route('admin.billetterie.offres.store') }}" method="POST" class="space-y-4">
                    @csrf
                    <x-input name="libelle" label="Libellé" required maxlength="100" placeholder="Pass mensuel" />
                    <div class="grid grid-cols-2 gap-4">
                        <x-input name="prix" type="number" label="Prix (FCFA)" required min="1" step="25" placeholder="5000" />
                        <x-input name="dureeJours" type="number" label="Durée (jours)" required min="1" :value="30" />
                    </div>
                    <x-checkbox name="actif" label="Mettre en vente immédiatement" :checked="count($offres) === 0" />
                    <div class="flex justify-end pt-4 border-t border-zinc-200 dark:border-zinc-800">
                        <x-button>Créer l'offre</x-button>
                    </div>
                </form>
            </x-card>
        </div>

        <x-modal show="editModalOpen" title="Modifier l'offre" description="Les abonnements déjà vendus gardent leur prix et leur durée.">
            <form :action="editUrl" method="POST" class="space-y-4">
                @csrf
                @method('PUT')
                <x-input name="libelle" label="Libellé" required maxlength="100" x-model="editData.libelle" />
                <div class="grid grid-cols-2 gap-4">
                    <x-input name="prix" type="number" label="Prix (FCFA)" required min="1" step="25" x-model="editData.prix" />
                    <x-input name="dureeJours" type="number" label="Durée (jours)" required min="1" x-model="editData.dureeJours" />
                </div>
                <x-checkbox name="actif" label="Offre en vente" x-model="editData.actif" />
                <x-modal-actions show="editModalOpen"><x-button>Mettre à jour</x-button></x-modal-actions>
            </form>
        </x-modal>
    </div>
@endsection
