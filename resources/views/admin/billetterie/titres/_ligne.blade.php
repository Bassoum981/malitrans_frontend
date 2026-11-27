{{--
    Ligne de tableau d'un abonnement. Paramètres : $t (TitreTransportResponseDto), $avecPassager (défaut : true).
    Nécessite un parent x-data="qrAbonnement()" (modale _modale-qr).
--}}
@php
    $fcfa = fn ($m) => number_format((float) $m, 0, ',', ' ') . ' FCFA';
    $date = fn ($d) => $d ? \Illuminate\Support\Carbon::parse($d)->format('d/m/Y') : '—';
    $statut = $t['statut'] ?? null;
    $fin = !empty($t['dateFin']) ? \Illuminate\Support\Carbon::parse($t['dateFin']) : null;
    $joursRestants = $fin && $statut === 'ACTIF' ? (int) now()->diffInDays($fin, false) : null;
@endphp
<tr class="hover:bg-zinc-50 dark:hover:bg-zinc-800/30 transition duration-150" data-recherche="{{ $t['codeTitre'] }} {{ $t['passagerNomComplet'] ?? '' }}">
    <td class="px-6 py-4">
        <div class="font-medium font-mono text-zinc-900 dark:text-zinc-200">{{ $t['codeTitre'] }}</div>
        <div class="text-xs text-zinc-500 dark:text-zinc-400 font-mono mt-0.5">{{ $t['referencePaiement'] ?? '' }}</div>
    </td>
    @if($avecPassager ?? true)
        <td class="px-6 py-4 text-zinc-700 dark:text-zinc-300">
            <a href="{{ route('admin.passagers.show', $t['passagerId']) }}" class="hover:underline">{{ $t['passagerNomComplet'] ?? 'Passager #' . $t['passagerId'] }}</a>
        </td>
    @endif
    <td class="px-6 py-4 text-zinc-700 dark:text-zinc-300">
        <div class="tabular-nums">{{ $date($t['dateDebut'] ?? null) }} → {{ $date($t['dateFin'] ?? null) }}</div>
        @if(($t['valideActuellement'] ?? null) === false && $statut === 'ACTIF')
            <div class="text-[11px] text-sky-700 dark:text-sky-400 mt-0.5">Commence le {{ $date($t['dateDebut']) }}</div>
        @elseif($joursRestants !== null && $joursRestants >= 0 && $joursRestants <= 5)
            <div class="text-[11px] text-amber-700 dark:text-amber-400 mt-0.5">Expire {{ $joursRestants === 0 ? 'aujourd\'hui' : 'dans ' . $joursRestants . ' jour(s)' }}</div>
        @endif
    </td>
    <td class="px-6 py-4 text-right font-medium font-mono tabular-nums text-zinc-900 dark:text-zinc-200">{{ $fcfa($t['montantPaye'] ?? 0) }}</td>
    <td class="px-6 py-4"><x-badge :enum="\App\Support\Statuts::TITRE" :value="$statut" /></td>
    <td class="px-6 py-4 text-right whitespace-nowrap">
        <div class="inline-flex items-center gap-3">
            @if($statut === 'ACTIF')
                <x-action variant="strong" x-on:click="ouvrir({{ \Illuminate\Support\Js::from(route('admin.billetterie.titres.qr', $t['codeTitre'])) }}, {{ \Illuminate\Support\Js::from($t['codeTitre']) }})">QR</x-action>
                <form action="{{ route('admin.billetterie.titres.suspendre', $t['codeTitre']) }}" method="POST"
                      data-confirm="L'abonnement {{ $t['codeTitre'] }} sera refusé au contrôle jusqu'à sa réactivation." data-confirm-title="Suspendre l'abonnement" data-confirm-label="Suspendre">
                    @csrf
                    <x-action type="submit" variant="danger">Suspendre</x-action>
                </form>
            @elseif($statut === 'SUSPENDU')
                <form action="{{ route('admin.billetterie.titres.reactiver', $t['codeTitre']) }}" method="POST">
                    @csrf
                    <x-action type="submit">Réactiver</x-action>
                </form>
            @else
                <span class="text-xs text-zinc-400">—</span>
            @endif
        </div>
    </td>
</tr>
