{{--
    Menu latéral : sections repliables (état mémorisé dans le navigateur), la section de la page courante est toujours ouverte.
--}}
@php
    $icones = [
        'tableau' => 'M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z',
        'volant' => 'M9 17a2 2 0 11-4 0 2 2 0 014 0zM19 17a2 2 0 11-4 0 2 2 0 014 0zM13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1',
        'caisse' => 'M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z',
        'outil' => 'M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065zM15 12a3 3 0 11-6 0 3 3 0 016 0z',
        'flotte' => 'M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10',
        'presse' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4',
        'badge' => 'M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2',
        'carte' => 'M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7',
        'bus' => 'M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4',
        'horloge' => 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z',
        'ticket' => 'M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z',
        'pass' => 'M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z',
        'etiquette' => 'M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z',
        'groupe' => 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z',
        'terminal' => 'M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z',
        'graphique' => 'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z',
        'balance' => 'M3 6l3 1m0 0l-3 9a5.002 5.002 0 006.001 0M6 7l3 9M6 7l6-2m6 2l3-1m-3 1l-3 9a5.002 5.002 0 006.001 0M18 7l3 9m-3-9l-6-2m0-2v2m0 16V5m0 16H9m3 0h3',
        'alerte' => 'M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z',
        'export' => 'M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4',
    ];

    // section => [route, motif actif, icône, libellé]
    $menu = [
        'Employés' => [
            ['admin.chauffeurs.index', 'admin.chauffeurs.*', 'volant', 'Chauffeurs'],
            ['admin.controleurs.index', 'admin.controleurs.*', 'badge', 'Contrôleurs'],
            ['admin.caissiers.index', 'admin.caissiers.*', 'caisse', 'Caissiers'],
            ['admin.mecaniciens.index', 'admin.mecaniciens.*', 'outil', 'Mécaniciens'],
            ['admin.responsables-flotte.index', 'admin.responsables-flotte.*', 'flotte', 'Responsables flotte'],
            ['admin.agents-exploitation.index', 'admin.agents-exploitation.*', 'presse', 'Agents d\'exploitation'],
        ],
        'Exploitation' => [
            ['admin.lignes.index', 'admin.lignes.*', 'carte', 'Lignes & arrêts'],
            ['admin.vehicules.index', 'admin.vehicules.*', 'bus', 'Véhicules'],
            ['admin.affectations.index', 'admin.affectations.*', 'horloge', 'Trajets'],
        ],
        'Commercial' => [
            ['admin.billetterie.billets.index', 'admin.billetterie.billets.*', 'ticket', 'Billets'],
            ['admin.billetterie.titres.index', 'admin.billetterie.titres.*', 'pass', 'Abonnements'],
            ['admin.billetterie.offres.index', 'admin.billetterie.offres.*', 'etiquette', 'Offres d\'abonnement'],
            ['admin.passagers.index', 'admin.passagers.*', 'groupe', 'Passagers'],
        ],
        'Caisse' => [
            ['admin.caisse.services.index', 'admin.caisse.services.*', 'caisse', 'Services & versements'],
            ['admin.appareils.index', 'admin.appareils.*', 'terminal', 'Terminaux POS'],
        ],
        'Pilotage' => [
            ['admin.rapports.recettes', 'admin.rapports.recettes', 'graphique', 'Recettes'],
            ['admin.rapports.ecarts', 'admin.rapports.ecarts', 'balance', 'Écarts de caisse'],
            ['admin.rapports.anomalies', 'admin.rapports.anomalies', 'alerte', 'Anomalies'],
            ['admin.rapports.exports', 'admin.rapports.exports*', 'export', 'Exports CSV'],
        ],
    ];

    $lien = fn (bool $actif) => 'flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-medium transition focus-visible:outline-2 focus-visible:outline-zinc-500 ' . ($actif
        ? 'bg-zinc-900 text-zinc-50 dark:bg-zinc-800 dark:text-zinc-100 shadow-sm'
        : 'text-zinc-600 dark:text-zinc-400 hover:bg-zinc-100 dark:hover:bg-zinc-800/50 hover:text-zinc-900 dark:hover:text-zinc-200');
@endphp

<nav class="flex-1 px-3 py-5 space-y-1 overflow-y-auto" aria-label="Navigation principale"
     x-data="{
        replies: JSON.parse(localStorage.getItem('menu-replie') || '[]'),
        basculer(section) {
            this.replies = this.replies.includes(section) ? this.replies.filter(s => s !== section) : [...this.replies, section];
            localStorage.setItem('menu-replie', JSON.stringify(this.replies));
        }
     }">
    <a href="{{ route('admin.dashboard') }}" class="{{ $lien(request()->routeIs('admin.dashboard')) }}" @if(request()->routeIs('admin.dashboard')) aria-current="page" @endif>
        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icones['tableau'] }}"></path></svg>
        Tableau de bord
    </a>

    @foreach($menu as $section => $liens)
        @php $sectionActive = collect($liens)->contains(fn ($l) => request()->routeIs($l[1])); @endphp
        <div class="pt-3" x-data="{ section: @js($section), active: @js($sectionActive) }">
            <button type="button" @click="basculer(section)" :aria-expanded="active || !replies.includes(section)"
                    class="w-full flex items-center justify-between px-3 py-1.5 rounded-lg text-[11px] font-semibold uppercase tracking-wider text-zinc-400 dark:text-zinc-500 hover:text-zinc-700 dark:hover:text-zinc-300 transition">
                {{ $section }}
                <svg class="w-3.5 h-3.5 transition-transform" :class="(active || !replies.includes(section)) ? '' : '-rotate-90'" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"></path></svg>
            </button>
            <div class="mt-1 space-y-0.5" x-show="active || !replies.includes(section)" x-collapse.duration.150ms>
                @foreach($liens as [$route, $motif, $icone, $libelle])
                    @php $actif = request()->routeIs($motif); @endphp
                    <a href="{{ route($route) }}" class="{{ $lien($actif) }}" @if($actif) aria-current="page" @endif>
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icones[$icone] }}"></path></svg>
                        {{ $libelle }}
                    </a>
                @endforeach
            </div>
        </div>
    @endforeach
</nav>
