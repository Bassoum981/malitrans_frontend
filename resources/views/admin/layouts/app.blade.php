<!DOCTYPE html>
<html lang="fr" class="h-full" x-data="{
    darkMode: document.documentElement.classList.contains('dark'),
    toggleTheme() {
        this.darkMode = !this.darkMode;
        localStorage.setItem('theme', this.darkMode ? 'dark' : 'light');
    }
}" :class="{ 'dark': darkMode }">
<head>
    {{-- yieldContent renvoie un titre déjà échappé : on le décode pour qu'il ne soit échappé qu'une fois dans le <title>. --}}
    @include('admin.partials.head', ['titre' => html_entity_decode(trim($__env->yieldContent('title', 'Tableau de bord')), ENT_QUOTES | ENT_HTML5)])
</head>
<body class="h-full font-sans antialiased bg-zinc-100 text-zinc-900 dark:bg-zinc-950 dark:text-zinc-100 flex" x-data="{ sidebarOpen: false }"
      @keydown.escape.window="sidebarOpen = false">

<a href="#contenu" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-[60] px-4 py-2 rounded-xl bg-zinc-900 text-white text-sm">Aller au contenu</a>

<!-- Barre de chargement entre les pages -->
<div x-data="barreChargement()" x-show="actif" x-cloak class="fixed top-0 inset-x-0 z-[70] h-0.5 overflow-hidden bg-zinc-200/50 dark:bg-zinc-800/50" aria-hidden="true">
    <div class="barre-chargement h-full w-1/3 bg-zinc-900 dark:bg-zinc-100"></div>
</div>

<!-- Fond du menu mobile -->
<div x-show="sidebarOpen" x-cloak x-transition.opacity @click="sidebarOpen = false" class="fixed inset-0 z-40 bg-zinc-950/50 backdrop-blur-sm lg:hidden" aria-hidden="true"></div>

<!-- Menu latéral -->
<aside class="fixed inset-y-0 left-0 z-50 w-64 bg-white dark:bg-zinc-900 border-r border-zinc-200 dark:border-zinc-800 -translate-x-full transition-transform duration-300 ease-in-out lg:translate-x-0 lg:static lg:inset-auto flex flex-col"
       :class="{ '-translate-x-full': !sidebarOpen, 'translate-x-0': sidebarOpen }">

    <div class="h-16 flex items-center justify-between px-5 border-b border-zinc-200 dark:border-zinc-800 shrink-0">
        <a href="{{ route('admin.dashboard') }}" class="flex items-center">
            <span class="text-xl font-bold tracking-wider text-zinc-900 dark:text-white">MALI<span class="text-zinc-400 font-normal">TRANS</span></span>
            <span class="ml-2 px-2 py-0.5 text-[10px] bg-zinc-100 dark:bg-zinc-800 text-zinc-700 dark:text-zinc-300 rounded border border-zinc-200 dark:border-zinc-700 font-mono">ADMIN</span>
        </a>
        <button type="button" @click="sidebarOpen = false" class="lg:hidden p-1.5 rounded-lg text-zinc-500 hover:text-zinc-900 dark:hover:text-zinc-100" aria-label="Fermer le menu">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"></path></svg>
        </button>
    </div>

    @include('admin.partials.navigation')

    <div class="p-3 border-t border-zinc-200 dark:border-zinc-800 shrink-0">
        <form action="{{ route('admin.logout') }}" method="POST">
            @csrf
            <button type="submit" class="w-full flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-medium text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-500/10 transition">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg>
                Déconnexion
            </button>
        </form>
    </div>
</aside>

<div class="flex-1 flex flex-col min-w-0 h-full">
    <!-- Barre du haut -->
    <header class="h-16 bg-white/80 dark:bg-zinc-900/80 backdrop-blur border-b border-zinc-200 dark:border-zinc-800 flex items-center justify-between gap-4 px-4 sm:px-6 shrink-0 z-30">
        <button type="button" @click="sidebarOpen = true" class="lg:hidden p-1.5 rounded-lg text-zinc-600 dark:text-zinc-400 hover:text-zinc-900 dark:hover:text-zinc-100" aria-label="Ouvrir le menu">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"></path></svg>
        </button>

        <div class="hidden md:block text-sm text-zinc-500 dark:text-zinc-400">{{ ucfirst(now()->locale('fr')->translatedFormat('l d F Y')) }}</div>

        <div class="flex items-center gap-3 ml-auto">
            <button type="button" @click="toggleTheme()" class="p-2 rounded-xl bg-zinc-100 dark:bg-zinc-800 text-zinc-600 dark:text-zinc-300 hover:bg-zinc-200 dark:hover:bg-zinc-700 transition"
                    :aria-label="darkMode ? 'Passer en mode clair' : 'Passer en mode sombre'" :title="darkMode ? 'Mode clair' : 'Mode sombre'">
                <svg x-show="darkMode" x-cloak class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                <svg x-show="!darkMode" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"></path></svg>
            </button>

            @php
                $adminUser = session('admin_user', []);
                $adminNom = $adminUser['nomComplet'] ?? 'Administrateur';
                $adminInitiales = collect(explode(' ', $adminNom))->filter()->take(2)
                    ->map(fn ($mot) => mb_strtoupper(mb_substr($mot, 0, 1)))->implode('');
            @endphp
            <div class="flex items-center gap-3 border-l border-zinc-200 dark:border-zinc-800 pl-3">
                <div class="text-right hidden sm:block">
                    <div class="text-sm font-medium text-zinc-700 dark:text-zinc-300">{{ $adminNom }}</div>
                    <div class="text-[11px] text-zinc-500 dark:text-zinc-400">{{ $adminUser['email'] ?? '' }}</div>
                </div>
                <div class="w-8 h-8 rounded-lg bg-zinc-100 dark:bg-zinc-800 border border-zinc-200 dark:border-zinc-700 flex items-center justify-center font-semibold text-zinc-800 dark:text-zinc-200 text-xs font-mono" aria-hidden="true">{{ $adminInitiales ?: 'AD' }}</div>
            </div>
        </div>
    </header>

    <main id="contenu" class="flex-1 overflow-y-auto bg-zinc-50 dark:bg-zinc-950 p-4 sm:p-8" tabindex="-1">
        @php $erreursChamps = collect($errors->getMessages())->except('api')->flatten()->unique(); @endphp
        @if($erreursChamps->isNotEmpty())
            <div class="mb-6 bg-red-50 dark:bg-red-500/10 border border-red-200 dark:border-red-500/20 text-red-700 dark:text-red-400 px-4 py-3 rounded-xl text-sm" role="alert">
                <p class="font-medium">{{ $erreursChamps->count() > 1 ? $erreursChamps->count() . ' champs sont à corriger :' : 'Un champ est à corriger :' }}</p>
                <ul class="mt-1 list-disc list-inside space-y-0.5 text-red-600 dark:text-red-400/90">
                    @foreach($erreursChamps->take(6) as $message)<li>{{ $message }}</li>@endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>
</div>

@include('admin.partials.toasts')
@include('admin.partials.confirmation')
</body>
</html>
