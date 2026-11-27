<!DOCTYPE html>
<html lang="fr" class="h-full" x-data="{
    darkMode: document.documentElement.classList.contains('dark'),
    toggleTheme() {
        this.darkMode = !this.darkMode;
        localStorage.setItem('theme', this.darkMode ? 'dark' : 'light');
    }
}" :class="{ 'dark': darkMode }">
<head>
    @include('admin.partials.head', ['titre' => 'Connexion'])
</head>
<body class="h-full font-sans antialiased bg-zinc-50 text-zinc-900 dark:bg-zinc-950 dark:text-zinc-100">

<button type="button" @click="toggleTheme()" class="fixed top-5 right-5 p-2 rounded-xl bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-800 text-zinc-600 dark:text-zinc-300 hover:bg-zinc-100 dark:hover:bg-zinc-800 transition shadow-sm"
        :aria-label="darkMode ? 'Passer en mode clair' : 'Passer en mode sombre'">
    <svg x-show="darkMode" x-cloak class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
    <svg x-show="!darkMode" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"></path></svg>
</button>

<main class="min-h-full flex items-center justify-center px-4 py-12">
    <div class="w-full max-w-md">
        <div class="flex items-center justify-center mb-8">
            <span class="text-2xl font-bold tracking-wider text-zinc-900 dark:text-white">MALI<span class="text-zinc-400 font-normal">TRANS</span></span>
            <span class="ml-2 px-2 py-0.5 text-[10px] bg-zinc-100 dark:bg-zinc-800 text-zinc-700 dark:text-zinc-300 rounded border border-zinc-200 dark:border-zinc-700 font-mono">ADMIN</span>
        </div>

        <div class="bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-800 rounded-2xl p-8 shadow-sm">
            <div class="mb-6">
                <h1 class="text-xl font-semibold tracking-tight text-zinc-900 dark:text-zinc-100">Connexion</h1>
                <p class="text-zinc-500 dark:text-zinc-400 text-sm mt-1">Accédez à l'espace d'administration du réseau.</p>
            </div>

            @if(session('success'))
                <div class="mb-6 bg-emerald-50 dark:bg-emerald-500/10 border border-emerald-200 dark:border-emerald-500/20 text-emerald-700 dark:text-emerald-400 px-4 py-3 rounded-xl text-sm flex items-center gap-3" role="status">
                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"></path></svg>
                    {{ session('success') }}
                </div>
            @endif

            @error('email')
                <div class="mb-6 bg-red-50 dark:bg-red-500/10 border border-red-200 dark:border-red-500/20 text-red-700 dark:text-red-400 px-4 py-3 rounded-xl text-sm flex items-center gap-3" role="alert">
                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                    <span>{{ $message }}</span>
                </div>
            @enderror

            <form action="{{ route('admin.login.submit') }}" method="POST" class="space-y-4" x-data="{ voir: false }">
                @csrf
                <x-input name="email" type="email" label="Adresse email" :show-error="false" required autofocus autocomplete="username" placeholder="admin@malitrans.ml" />

                <div>
                    <label for="champ-password" class="block text-xs font-medium text-zinc-600 dark:text-zinc-400 mb-1.5">Mot de passe</label>
                    <div class="relative">
                        <input id="champ-password" :type="voir ? 'text' : 'password'" type="password" name="password" required autocomplete="current-password" placeholder="••••••••••••"
                               class="w-full bg-zinc-50 dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 rounded-xl pl-3.5 pr-11 py-2.5 text-zinc-900 dark:text-zinc-100 text-sm focus:outline-none focus:ring-2 focus:border-zinc-500 focus:ring-zinc-500/15 transition">
                        <button type="button" @click="voir = !voir" class="absolute inset-y-0 right-0 px-3.5 text-zinc-400 hover:text-zinc-700 dark:hover:text-zinc-200 transition"
                                :aria-label="voir ? 'Masquer le mot de passe' : 'Afficher le mot de passe'" :aria-pressed="voir">
                            <svg x-show="!voir" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                            <svg x-show="voir" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"></path></svg>
                        </button>
                    </div>
                </div>

                <x-button class="w-full mt-2">Se connecter</x-button>
            </form>
        </div>

        <p class="mt-8 text-center text-xs text-zinc-400 dark:text-zinc-500">&copy; {{ date('Y') }} MaliTrans. Tous droits réservés.</p>
    </div>
</main>
</body>
</html>
