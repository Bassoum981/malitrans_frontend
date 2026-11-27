@extends('admin.layouts.app')

@section('title', 'Terminaux POS')

@use('Illuminate\Support\Carbon')

@php $dateHeure = fn ($d) => $d ? Carbon::parse($d)->format('d/m/Y H:i') : '—'; @endphp

@section('content')
    <x-page-header title="Terminaux POS" description="Appareils des receveurs autorisés à signer des billets hors ligne. Un appareil perdu ou volé doit être révoqué." />

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
        <div class="xl:col-span-2">
            <x-table searchable search-placeholder="Rechercher un code ou un libellé…" :columns="['Appareil', 'Clé publique', ['Billets émis', 'right'], 'Statut', ['Action', 'right']]">
                @forelse($appareils as $a)
                    <tr class="hover:bg-zinc-50 dark:hover:bg-zinc-800/30 transition duration-150 {{ $a['actif'] ? '' : 'opacity-60' }}" data-recherche="{{ $a['code'] }} {{ $a['libelle'] ?? '' }}">
                        <td class="px-6 py-4">
                            <div class="font-medium font-mono text-zinc-900 dark:text-zinc-200">{{ $a['code'] }}</div>
                            <div class="text-xs text-zinc-500 dark:text-zinc-400 mt-0.5">{{ $a['libelle'] ?? 'Sans libellé' }}</div>
                        </td>
                        <td class="px-6 py-4">
                            <button type="button" x-data="{ copie: false }" @click="navigator.clipboard?.writeText(@js($a['clePublique'])); copie = true; setTimeout(() => copie = false, 1500)"
                                    class="font-mono text-xs text-zinc-600 dark:text-zinc-400 hover:text-zinc-900 dark:hover:text-zinc-100 transition" title="Copier la clé complète">
                                <span x-show="!copie">…{{ substr($a['clePublique'], -12) }}</span>
                                <span x-show="copie" x-cloak class="text-emerald-600 dark:text-emerald-400">Copiée</span>
                            </button>
                        </td>
                        <td class="px-6 py-4 text-right font-mono tabular-nums text-zinc-700 dark:text-zinc-300" title="Dernier compteur de billet hors ligne synchronisé">{{ $a['dernierCompteur'] ?? 0 }}</td>
                        <td class="px-6 py-4">
                            @if($a['actif'])
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs font-medium border bg-emerald-50 dark:bg-emerald-500/10 text-emerald-700 dark:text-emerald-400 border-emerald-200 dark:border-emerald-500/20"><span class="w-1.5 h-1.5 rounded-full bg-emerald-500" aria-hidden="true"></span>Actif</span>
                                <div class="text-[11px] text-zinc-500 dark:text-zinc-400 mt-1">Enrôlé le {{ $dateHeure($a['enroleLe'] ?? null) }}</div>
                            @else
                                <span class="inline-flex items-center px-2.5 py-1 rounded-md text-xs font-medium border bg-red-50 dark:bg-red-500/10 text-red-700 dark:text-red-400 border-red-200 dark:border-red-500/20">Révoqué</span>
                                <div class="text-[11px] text-zinc-500 dark:text-zinc-400 mt-1">le {{ $dateHeure($a['revoqueLe'] ?? null) }}</div>
                            @endif
                        </td>
                        <td class="px-6 py-4 text-right">
                            @if($a['actif'])
                                <form action="{{ route('admin.appareils.revoquer', $a['id']) }}" method="POST"
                                      data-confirm="Action définitive : les ventes signées par {{ $a['code'] }} après la révocation seront rejetées à la synchronisation. Pour le réutiliser, il faudra l'enrôler à nouveau avec une nouvelle clé."
                                      data-confirm-title="Révoquer {{ $a['code'] }}" data-confirm-label="Révoquer">
                                    @csrf
                                    <x-action type="submit" variant="danger">Révoquer</x-action>
                                </form>
                            @else
                                <span class="text-xs text-zinc-400">—</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <x-empty-row :colspan="5" title="Aucun terminal enrôlé" description="Enrôlez le terminal d'un receveur avec le formulaire pour lui permettre de vendre hors ligne." icon="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z" />
                @endforelse
            </x-table>
        </div>

        <x-card title="Enrôler un terminal" description="L'app contrôleur affiche son code et sa clé publique au premier lancement." class="h-fit">
            <form action="{{ route('admin.appareils.store') }}" method="POST" class="space-y-4">
                @csrf
                <div class="grid grid-cols-3 gap-4">
                    <x-input name="code" label="Code" maxlength="8" pattern="[A-Za-z0-9]{2,8}" :value="$codeSuivant" mono input-class="uppercase" />
                    <x-input name="libelle" label="Libellé" maxlength="100" placeholder="POS bus 12" class="col-span-2" />
                </div>
                <p class="-mt-2 text-[11px] text-zinc-400 dark:text-zinc-500">Code proposé automatiquement : il doit correspondre à celui configuré sur l'appareil.</p>
                <x-textarea name="clePublique" label="Clé publique (Base64 X.509)" rows="3" required maxlength="512" placeholder="MCowBQYDK2VwAyEA…" input-class="font-mono text-xs break-all" hint="Clé Ed25519 de l'appareil. La clé privée ne quitte jamais le terminal." />
                <div class="flex justify-end pt-4 border-t border-zinc-200 dark:border-zinc-800">
                    <x-button>Enrôler</x-button>
                </div>
            </form>
        </x-card>
    </div>
@endsection
