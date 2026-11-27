@extends('admin.layouts.app')

@section('title', 'Anomalies')

@use('App\Support\Statuts')
@use('Illuminate\Support\Carbon')

@section('content')
    <div x-data="{ type: '' }">
        <x-page-header title="Anomalies" description="Irrégularités détectées à la synchronisation des terminaux. Rien n'est annulé après coup : elles servent au contrôle." />

        @include('admin.rapports._periode', ['route' => 'admin.rapports.anomalies', 'inclureResolues' => $inclureResolues])

        @if(count($parType))
            <div class="flex flex-wrap gap-2 mb-6" role="group" aria-label="Filtrer par type">
                <button type="button" @click="type = ''" :aria-pressed="type === ''"
                        class="inline-flex items-center gap-2 px-2.5 py-1 rounded-md text-xs font-medium border transition"
                        :class="type === '' ? 'bg-zinc-900 dark:bg-zinc-100 text-zinc-50 dark:text-zinc-950 border-transparent' : 'bg-white dark:bg-zinc-900 text-zinc-600 dark:text-zinc-400 border-zinc-200 dark:border-zinc-800'">
                    Toutes <span class="font-mono">{{ array_sum($parType) }}</span>
                </button>
                @foreach($parType as $t => $nombre)
                    <button type="button" @click="type = type === '{{ $t }}' ? '' : '{{ $t }}'" :aria-pressed="type === '{{ $t }}'"
                            class="{{ Statuts::badge(Statuts::ANOMALIE, $t) }} gap-2 transition" :class="type && type !== '{{ $t }}' ? 'opacity-40' : ''">
                        {{ Statuts::libelle(Statuts::ANOMALIE, $t) }} <span class="font-mono font-semibold">{{ $nombre }}</span>
                    </button>
                @endforeach
            </div>
        @endif

        <x-table searchable search-placeholder="Rechercher un agent, un terminal, un billet…" :columns="['Détectée', 'Type', 'Description', 'Agent / terminal', 'Référence']">
            @forelse($anomalies as $a)
                <tr class="hover:bg-zinc-50 dark:hover:bg-zinc-800/30 transition duration-150 {{ $a['resolue'] ? 'opacity-60' : '' }}" x-show="!type || type === @js($a['type'])"
                    data-recherche="{{ $a['description'] }} {{ $a['agentNomComplet'] ?? '' }} {{ $a['appareilCode'] ?? '' }} {{ $a['numeroBillet'] ?? '' }} {{ Statuts::libelle(Statuts::ANOMALIE, $a['type']) }}">
                    <td class="px-6 py-4 font-mono text-xs text-zinc-700 dark:text-zinc-300 whitespace-nowrap">{{ Carbon::parse($a['detecteeLe'])->format('d/m/Y H:i') }}</td>
                    <td class="px-6 py-4">
                        <x-badge :enum="Statuts::ANOMALIE" :value="$a['type']" />
                        @if($a['resolue'])<div class="text-[11px] text-emerald-700 dark:text-emerald-400 mt-1">Résolue</div>@endif
                    </td>
                    <td class="px-6 py-4 text-zinc-700 dark:text-zinc-300 max-w-96">{{ $a['description'] }}</td>
                    <td class="px-6 py-4 text-zinc-700 dark:text-zinc-300">
                        <div>{{ $a['agentNomComplet'] ?? '—' }}</div>
                        @if(!empty($a['appareilCode']))<div class="text-xs font-mono text-zinc-500 dark:text-zinc-400 mt-0.5">{{ $a['appareilCode'] }}</div>@endif
                    </td>
                    <td class="px-6 py-4 text-xs font-mono text-zinc-600 dark:text-zinc-400">
                        @if(!empty($a['numeroBillet']))<div>{{ $a['numeroBillet'] }}</div>@endif
                        @if(!empty($a['affectationId']))<div class="mt-0.5">Trajet #{{ $a['affectationId'] }}</div>@endif
                    </td>
                </tr>
            @empty
                <x-empty-row :colspan="5" title="Aucune anomalie sur la période" description="Les synchronisations des terminaux n'ont signalé aucune irrégularité." icon="M5 13l4 4L19 7" />
            @endforelse
        </x-table>
    </div>
@endsection
