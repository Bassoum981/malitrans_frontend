@extends('admin.layouts.app')

@section('title', 'Passagers')

@section('content')
    <div x-data="{ createModalOpen: {{ $errors->any() && old('_form') === 'creation' ? 'true' : 'false' }} }">
        <x-page-header title="Passagers" description="Comptes de l'application usager. Créez un compte en agence pour vendre un abonnement.">
            <x-button type="button" @click="createModalOpen = true">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"></path></svg>
                Nouveau passager
            </x-button>
        </x-page-header>

        <x-table searchable search-placeholder="Rechercher par nom, email, téléphone (page courante)…" :columns="['Passager', 'Contact', 'Adresse', 'Statut', ['Fiche', 'right']]">
            @forelse($passagers as $p)
                <tr class="hover:bg-zinc-50 dark:hover:bg-zinc-800/30 transition duration-150" data-recherche="{{ $p['prenom'] }} {{ $p['nom'] }} {{ $p['email'] }} {{ $p['telephone'] }}">
                    <td class="px-6 py-4">
                        <a href="{{ route('admin.passagers.show', $p['id']) }}" class="font-medium text-zinc-900 dark:text-zinc-200 hover:underline">{{ $p['prenom'] }} {{ $p['nom'] }}</a>
                        <div class="text-xs text-zinc-500 dark:text-zinc-400 font-mono mt-0.5">#{{ $p['id'] }}</div>
                    </td>
                    <td class="px-6 py-4 text-zinc-700 dark:text-zinc-300">
                        <div>{{ $p['email'] }}</div>
                        <div class="text-xs text-zinc-500 dark:text-zinc-400 mt-0.5">{{ $p['telephone'] }}</div>
                    </td>
                    <td class="px-6 py-4 text-zinc-700 dark:text-zinc-300">{{ $p['adresse'] ?? '—' }}</td>
                    <td class="px-6 py-4">@include('admin.partials.statut-compte', ['compte' => $p])</td>
                    <td class="px-6 py-4 text-right"><x-action variant="strong" :href="route('admin.passagers.show', $p['id'])">Ouvrir</x-action></td>
                </tr>
            @empty
                <x-empty-row :colspan="5" title="Aucun passager inscrit" description="Les passagers s'inscrivent depuis l'application ; vous pouvez aussi créer un compte en agence." icon="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z">
                    <x-button size="sm" type="button" @click="createModalOpen = true">Nouveau passager</x-button>
                </x-empty-row>
            @endforelse
            <x-slot:footer>@include('admin.partials.pagination', ['pagination' => $pagination])</x-slot:footer>
        </x-table>

        <x-modal show="createModalOpen" title="Nouveau compte passager" description="Le passager pourra se connecter à l'application avec ces identifiants." width="xl">
            <form action="{{ route('admin.passagers.store') }}" method="POST" class="space-y-4">
                @csrf
                <input type="hidden" name="_form" value="creation">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <x-input name="nom" label="Nom" required maxlength="100" autocomplete="family-name" />
                    <x-input name="prenom" label="Prénom" required maxlength="100" autocomplete="given-name" />
                    <x-input name="email" type="email" label="Email" required maxlength="150" autocomplete="off" />
                    <x-input name="telephone" type="tel" label="Téléphone" required maxlength="30" placeholder="+223 70 00 00 00" />
                    <x-input name="motDePasse" type="password" label="Mot de passe provisoire" required minlength="6" autocomplete="new-password" hint="À communiquer au passager." />
                    <x-input name="adresse" label="Adresse" maxlength="255" />
                </div>
                <x-modal-actions show="createModalOpen"><x-button>Créer le compte</x-button></x-modal-actions>
            </form>
        </x-modal>
    </div>
@endsection
