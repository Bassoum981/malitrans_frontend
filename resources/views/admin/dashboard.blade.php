@extends('admin.layouts.app')

@section('title', 'Tableau de bord')

@use('App\Support\Statuts')
@use('Illuminate\Support\Carbon')

@php
    $fcfa = fn ($m, $signe = false) => ($signe && $m > 0 ? '+' : '') . number_format((float) $m, 0, ',', ' ') . ' FCFA';
    $nombre = fn ($n) => number_format((float) $n, 0, ',', ' ');
    $carte = 'bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-800 rounded-2xl shadow-sm';
    $jour = Carbon::parse($date)->locale('fr');
    $estAujourdhui = $jour->isToday();

    $r = $tdb['recettes'] ?? [];
    $ex = $tdb['exploitation'] ?? [];
    $fr = $tdb['frequentation'] ?? [];
    $rem = $tdb['remplissage'] ?? [];
    $caisse = $tdb['caisse'] ?? [];
    $anomalies = $tdb['anomalies'] ?? [];
    $flotte = $tdb['flotte'] ?? [];
    $tendance = $tdb['tendance7Jours'] ?? [];
    $variation = $r['variationVeillePourcent'] ?? null;

    // Fréquentation et remplissage réunis par ligne
    $parLigne = collect($fr['parLigne'] ?? [])->keyBy('ligneNumero');
    foreach ($rem['parLigne'] ?? [] as $l) {
        $parLigne[$l['ligneNumero']] = ($parLigne[$l['ligneNumero']] ?? []) + $l;
    }
    $parLigne = $parLigne->sortByDesc(fn ($l) => $l['total'] ?? $l['montees'] ?? 0)->values();

    $maxTendance = max(1, collect($tendance)->max('totalEncaisse') ?? 0);
@endphp

@section('content')
    <!-- En-tête -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-8">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-zinc-900 dark:text-zinc-100">Tableau de bord</h1>
            <p class="text-zinc-500 dark:text-zinc-400 text-sm mt-1">
                {{ ucfirst($jour->translatedFormat('l d F Y')) }}
                @if(!empty($tdb['genereLe'])) · actualisé à {{ Carbon::parse($tdb['genereLe'])->format('H:i') }} @endif
            </p>
        </div>
        <form method="GET" action="{{ route('admin.dashboard') }}" class="flex items-center gap-2">
            <a href="{{ route('admin.dashboard', ['date' => $jour->copy()->subDay()->toDateString()]) }}" class="p-2.5 rounded-xl bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-800 text-zinc-600 dark:text-zinc-400 hover:text-zinc-900 dark:hover:text-zinc-100 transition" title="Jour précédent">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"></path></svg>
            </a>
            <input type="date" name="date" value="{{ $date }}" onchange="this.form.submit()" class="bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-800 rounded-xl px-3.5 py-2 text-zinc-900 dark:text-zinc-100 text-sm focus:border-zinc-500 focus:outline-none">
            <a href="{{ route('admin.dashboard', ['date' => $jour->copy()->addDay()->toDateString()]) }}" class="p-2.5 rounded-xl bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-800 text-zinc-600 dark:text-zinc-400 hover:text-zinc-900 dark:hover:text-zinc-100 transition" title="Jour suivant">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"></path></svg>
            </a>
            @unless($estAujourdhui)
                <a href="{{ route('admin.dashboard') }}" class="px-3.5 py-2 rounded-xl bg-zinc-900 dark:bg-zinc-100 text-zinc-50 dark:text-zinc-950 text-sm font-medium">Aujourd'hui</a>
            @endunless
        </form>
    </div>

    @if(! $tdb)
        <div class="{{ $carte }} p-8 text-center text-sm text-zinc-500 dark:text-zinc-400">{{ $erreur }}</div>
    @else
        <!-- Recettes -->
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
            <a href="{{ route('admin.rapports.recettes', ['date' => $date]) }}" class="{{ $carte }} px-5 py-4 hover:border-zinc-300 dark:hover:border-zinc-700 transition">
                <div class="text-xs text-zinc-500 dark:text-zinc-400">Total encaissé</div>
                <div class="text-2xl font-semibold text-zinc-900 dark:text-zinc-100 mt-1 font-mono">{{ $fcfa($r['totalEncaisse'] ?? 0) }}</div>
                <div class="text-xs mt-1 {{ $variation === null ? 'text-zinc-400' : ($variation >= 0 ? 'text-emerald-700 dark:text-emerald-400' : 'text-red-600 dark:text-red-400') }}">
                    {{ $variation === null ? 'Pas de comparaison avec la veille' : ($variation >= 0 ? '+' : '') . number_format($variation, 1, ',', ' ') . ' % vs veille' }}
                </div>
            </a>
            <div class="{{ $carte }} px-5 py-4">
                <div class="text-xs text-zinc-500 dark:text-zinc-400">Billets vendus</div>
                <div class="text-2xl font-semibold text-zinc-900 dark:text-zinc-100 mt-1 font-mono">{{ $nombre($r['nombreBillets'] ?? 0) }}</div>
                <div class="text-xs text-zinc-500 dark:text-zinc-400 mt-1">{{ $fcfa($r['montantBillets'] ?? 0) }}</div>
            </div>
            <div class="{{ $carte }} px-5 py-4">
                <div class="text-xs text-zinc-500 dark:text-zinc-400">Abonnements vendus</div>
                <div class="text-2xl font-semibold text-zinc-900 dark:text-zinc-100 mt-1 font-mono">{{ $nombre($r['nombreAbonnements'] ?? 0) }}</div>
                <div class="text-xs text-zinc-500 dark:text-zinc-400 mt-1">{{ $fcfa($r['montantAbonnements'] ?? 0) }}</div>
            </div>
            <div class="{{ $carte }} px-5 py-4">
                <div class="text-xs text-zinc-500 dark:text-zinc-400">Billets annulés</div>
                <div class="text-2xl font-semibold text-zinc-900 dark:text-zinc-100 mt-1 font-mono">{{ $nombre($r['nombreBilletsAnnules'] ?? 0) }}</div>
                <div class="text-xs text-zinc-500 dark:text-zinc-400 mt-1">{{ $fcfa($r['montantBilletsAnnules'] ?? 0) }} retirés</div>
            </div>
        </div>

        <div class="grid grid-cols-1 xl:grid-cols-3 gap-6 mb-6">
            <!-- Tendance 7 jours -->
            <div class="{{ $carte }} p-6 xl:col-span-2">
                <div class="flex items-center justify-between mb-5">
                    <h2 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">Encaissements sur 7 jours</h2>
                    <span class="text-xs text-zinc-500 dark:text-zinc-400">{{ $fcfa(collect($tendance)->sum('totalEncaisse')) }} au total</span>
                </div>
                <div class="flex items-end gap-3 h-44" role="img" aria-label="Histogramme des encaissements sur 7 jours">
                    @foreach($tendance as $t)
                        @php
                            $hauteur = round(($t['totalEncaisse'] ?? 0) / $maxTendance * 100);
                            $estJour = $t['date'] === $date;
                        @endphp
                        <a href="{{ route('admin.dashboard', ['date' => $t['date']]) }}" class="group flex-1 flex flex-col items-center justify-end h-full gap-2"
                           title="{{ Carbon::parse($t['date'])->format('d/m') }} : {{ $fcfa($t['totalEncaisse'] ?? 0) }} · {{ $t['nombreBillets'] ?? 0 }} billets · {{ $t['montees'] ?? 0 }} montées">
                            <span class="text-[10px] font-mono text-zinc-500 dark:text-zinc-400 opacity-0 group-hover:opacity-100 transition">{{ $nombre($t['totalEncaisse'] ?? 0) }}</span>
                            <div class="w-full rounded-t-md transition {{ $estJour ? 'bg-zinc-900 dark:bg-zinc-100' : 'bg-zinc-300 dark:bg-zinc-700 group-hover:bg-zinc-400 dark:group-hover:bg-zinc-600' }}"
                                 style="height: {{ max(2, $hauteur) }}%"></div>
                        </a>
                    @endforeach
                </div>
                <div class="flex gap-3 mt-2 border-t border-zinc-200 dark:border-zinc-800 pt-2">
                    @foreach($tendance as $t)
                        <div class="flex-1 text-center text-[11px] {{ $t['date'] === $date ? 'font-semibold text-zinc-900 dark:text-zinc-100' : 'text-zinc-500 dark:text-zinc-400' }}">
                            {{ Carbon::parse($t['date'])->locale('fr')->translatedFormat('D d') }}
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Caisse -->
            <div class="{{ $carte }} p-6">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">Caisse</h2>
                    <a href="{{ route('admin.caisse.services.index') }}" class="text-xs font-medium text-zinc-500 hover:text-zinc-900 dark:hover:text-zinc-100">Voir</a>
                </div>
                <dl class="space-y-3 text-sm">
                    <div class="flex justify-between"><dt class="text-zinc-500 dark:text-zinc-400">Receveurs en service</dt><dd class="font-mono text-zinc-900 dark:text-zinc-200">{{ $caisse['servicesOuverts'] ?? 0 }}</dd></div>
                    <div class="flex justify-between"><dt class="text-zinc-500 dark:text-zinc-400">Services à verser</dt><dd class="font-mono text-zinc-900 dark:text-zinc-200">{{ $caisse['servicesAVerser'] ?? 0 }}</dd></div>
                    <div class="flex justify-between"><dt class="text-zinc-500 dark:text-zinc-400">Montant à recevoir</dt><dd class="font-mono font-semibold {{ ($caisse['montantAVerser'] ?? 0) > 0 ? 'text-amber-700 dark:text-amber-400' : 'text-zinc-900 dark:text-zinc-200' }}">{{ $fcfa($caisse['montantAVerser'] ?? 0) }}</dd></div>
                    <div class="flex justify-between pt-3 border-t border-zinc-200 dark:border-zinc-800"><dt class="text-zinc-500 dark:text-zinc-400">Versements du jour</dt><dd class="font-mono text-zinc-900 dark:text-zinc-200">{{ $caisse['versementsDuJour'] ?? 0 }} · {{ $fcfa($caisse['montantVerse'] ?? 0) }}</dd></div>
                    <div class="flex justify-between">
                        <dt class="text-zinc-500 dark:text-zinc-400">Écarts</dt>
                        <dd class="font-mono {{ ($caisse['totalEcarts'] ?? 0) < 0 ? 'text-red-600 dark:text-red-400' : 'text-zinc-900 dark:text-zinc-200' }}">
                            <a href="{{ route('admin.rapports.ecarts', ['du' => $date, 'au' => $date]) }}" class="hover:underline">{{ $caisse['nombreEcarts'] ?? 0 }} · {{ $fcfa($caisse['totalEcarts'] ?? 0, true) }}</a>
                        </dd>
                    </div>
                </dl>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
            <!-- Exploitation -->
            <div class="{{ $carte }} p-6">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">Trajets · {{ $ex['nombreTrajets'] ?? 0 }}</h2>
                    <a href="{{ route('admin.affectations.index', ['date' => $date]) }}" class="text-xs font-medium text-zinc-500 hover:text-zinc-900 dark:hover:text-zinc-100">Voir</a>
                </div>
                <div class="grid grid-cols-2 gap-2">
                    @foreach(Statuts::TRAJET as $statut => [$libelle])
                        <div class="flex items-center justify-between px-3 py-2 rounded-xl bg-zinc-50 dark:bg-zinc-950/60 border border-zinc-200 dark:border-zinc-800">
                            <span class="{{ Statuts::badge(Statuts::TRAJET, $statut) }}">{{ $libelle }}</span>
                            <span class="font-mono text-sm font-semibold text-zinc-900 dark:text-zinc-100">{{ $ex['trajetsParStatut'][$statut] ?? 0 }}</span>
                        </div>
                    @endforeach
                </div>
                @if(!empty($ex['trajetsInterrompus']))
                    <div class="mt-4 pt-4 border-t border-zinc-200 dark:border-zinc-800 space-y-2">
                        <div class="text-xs font-medium text-red-600 dark:text-red-400">Interrompus</div>
                        @foreach($ex['trajetsInterrompus'] as $t)
                            <div class="flex justify-between text-xs text-zinc-600 dark:text-zinc-400">
                                <span class="font-mono">{{ $t['ligneNumero'] }} · {{ substr($t['heureDebut'], 0, 5) }} · {{ $t['immatriculation'] }}</span>
                                <span>{{ $t['montees'] ?? 0 }} montées</span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <!-- Flotte -->
            <div class="{{ $carte }} p-6">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">Flotte · {{ array_sum($flotte) }} bus</h2>
                    <a href="{{ route('admin.vehicules.index') }}" class="text-xs font-medium text-zinc-500 hover:text-zinc-900 dark:hover:text-zinc-100">Voir</a>
                </div>
                <div class="space-y-3">
                    @foreach(Statuts::VEHICULE as $etat => [$libelle])
                        @php $part = array_sum($flotte) ? round(($flotte[$etat] ?? 0) / array_sum($flotte) * 100) : 0; @endphp
                        <div>
                            <div class="flex justify-between text-xs mb-1">
                                <span class="text-zinc-600 dark:text-zinc-400">{{ $libelle }}</span>
                                <span class="font-mono text-zinc-900 dark:text-zinc-100">{{ $flotte[$etat] ?? 0 }}</span>
                            </div>
                            <div class="h-1.5 rounded-full bg-zinc-100 dark:bg-zinc-800 overflow-hidden">
                                <div class="h-full rounded-full {{ $etat === 'EN_SERVICE' ? 'bg-zinc-900 dark:bg-zinc-100' : ($etat === 'EN_PANNE' ? 'bg-red-500' : 'bg-zinc-400 dark:bg-zinc-600') }}" style="width: {{ $part }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Fréquentation & anomalies -->
            <div class="{{ $carte }} p-6">
                <h2 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100 mb-4">Fréquentation</h2>
                <div class="text-3xl font-semibold font-mono text-zinc-900 dark:text-zinc-100">{{ $nombre($fr['totalMontees'] ?? 0) }} <span class="text-sm font-normal text-zinc-500">montées</span></div>
                <dl class="mt-3 space-y-2 text-sm">
                    <div class="flex justify-between"><dt class="text-zinc-500 dark:text-zinc-400">Billets</dt><dd class="font-mono text-zinc-900 dark:text-zinc-200">{{ $fr['billets'] ?? 0 }}</dd></div>
                    <div class="flex justify-between"><dt class="text-zinc-500 dark:text-zinc-400">Abonnés ({{ $fr['abonnesDistincts'] ?? 0 }} distincts)</dt><dd class="font-mono text-zinc-900 dark:text-zinc-200">{{ $fr['monteesAbonnes'] ?? 0 }}</dd></div>
                    <div class="flex justify-between"><dt class="text-zinc-500 dark:text-zinc-400">Transferts après panne</dt><dd class="font-mono text-zinc-900 dark:text-zinc-200">{{ $fr['transferts'] ?? 0 }}</dd></div>
                    <div class="flex justify-between"><dt class="text-zinc-500 dark:text-zinc-400" title="Montées / capacité : dépasse normalement 100 % en urbain">Montées / capacité</dt><dd class="font-mono text-zinc-900 dark:text-zinc-200">{{ number_format($rem['tauxMoyen'] ?? 0, 1, ',', ' ') }} %</dd></div>
                </dl>
                <a href="{{ route('admin.rapports.anomalies') }}" class="mt-4 pt-4 border-t border-zinc-200 dark:border-zinc-800 flex items-center justify-between text-sm group">
                    <span class="text-zinc-500 dark:text-zinc-400 group-hover:text-zinc-900 dark:group-hover:text-zinc-100">Anomalies non résolues</span>
                    <span class="px-2 py-0.5 rounded-md font-mono text-xs font-semibold {{ ($anomalies['nonResolues'] ?? 0) > 0 ? 'bg-red-600 text-white' : 'bg-zinc-100 dark:bg-zinc-800 text-zinc-500' }}">{{ $anomalies['nonResolues'] ?? 0 }}</span>
                </a>
            </div>
        </div>

        <!-- Par ligne -->
        <div class="{{ $carte }} overflow-hidden">
            <div class="px-6 py-4 border-b border-zinc-200 dark:border-zinc-800 flex items-center justify-between">
                <h2 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">Par ligne</h2>
                <span class="text-xs text-zinc-500 dark:text-zinc-400">{{ $rem['trajetsEnSurcharge'] ?? 0 }} trajet(s) en surcharge</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                    <tr class="border-b border-zinc-200 dark:border-zinc-800 text-zinc-500 dark:text-zinc-400 text-xs uppercase tracking-wider bg-zinc-50 dark:bg-zinc-950/60">
                        <th class="px-6 py-3 font-medium">Ligne</th>
                        <th class="px-6 py-3 font-medium text-right">Trajets</th>
                        <th class="px-6 py-3 font-medium text-right">Billets</th>
                        <th class="px-6 py-3 font-medium text-right">Abonnés</th>
                        <th class="px-6 py-3 font-medium text-right">Transferts</th>
                        <th class="px-6 py-3 font-medium text-right">Montées</th>
                        <th class="px-6 py-3 font-medium text-right" title="Dépasse normalement 100 % en urbain (rotation des passagers)">Montées / capacité</th>
                    </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800/80 text-sm font-mono">
                    @forelse($parLigne as $l)
                        <tr class="hover:bg-zinc-50 dark:hover:bg-zinc-800/30 transition duration-150">
                            <td class="px-6 py-3 font-sans"><span class="font-mono font-medium text-zinc-900 dark:text-zinc-200">{{ $l['ligneNumero'] }}</span> <span class="text-zinc-500 dark:text-zinc-400">{{ $l['ligneNom'] ?? '' }}</span></td>
                            <td class="px-6 py-3 text-right text-zinc-700 dark:text-zinc-300">{{ $l['trajets'] ?? '—' }}</td>
                            <td class="px-6 py-3 text-right text-zinc-700 dark:text-zinc-300">{{ $l['billets'] ?? 0 }}</td>
                            <td class="px-6 py-3 text-right text-zinc-700 dark:text-zinc-300">{{ $l['monteesAbonnes'] ?? 0 }}</td>
                            <td class="px-6 py-3 text-right text-zinc-700 dark:text-zinc-300">{{ $l['transferts'] ?? 0 }}</td>
                            <td class="px-6 py-3 text-right font-semibold text-zinc-900 dark:text-zinc-100">{{ $l['total'] ?? $l['montees'] ?? 0 }}</td>
                            <td class="px-6 py-3 text-right text-zinc-700 dark:text-zinc-300">{{ isset($l['taux']) ? number_format($l['taux'], 1, ',', ' ') . ' %' : '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-6 py-10 text-center text-zinc-500 text-sm font-sans">Aucune activité ce jour.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif
@endsection
