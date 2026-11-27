{{--
    Notifications : messages flash (succès, erreur de l'API) affichés en bas à droite, fermeture automatique.
    Depuis le JS : Alpine.store('toasts').ajouter('succes' | 'erreur' | 'info', 'Message').
--}}
@php
    $flash = array_values(array_filter([
        session('success') ? ['succes', session('success')] : null,
        session('error') ? ['erreur', session('error')] : null,
        $errors->has('api') ? ['erreur', $errors->first('api')] : null,
    ]));
@endphp
<div x-data x-init='@json($flash).forEach(([type, message]) => $store.toasts.ajouter(type, message))'
     class="fixed bottom-4 right-4 left-4 sm:left-auto z-[60] flex flex-col items-end gap-2 pointer-events-none" aria-live="polite" aria-atomic="false">
    <template x-for="toast in $store.toasts.liste" :key="toast.id">
        <div x-transition:enter="ease-out duration-200" x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0"
             x-transition:leave="ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
             :role="toast.type === 'erreur' ? 'alert' : 'status'"
             class="pointer-events-auto w-full sm:w-96 flex items-start gap-3 px-4 py-3 rounded-xl border shadow-lg text-sm bg-white dark:bg-zinc-900"
             :class="{
                'border-emerald-200 dark:border-emerald-500/30': toast.type === 'succes',
                'border-red-200 dark:border-red-500/30': toast.type === 'erreur',
                'border-zinc-200 dark:border-zinc-800': toast.type === 'info',
             }">
            <span class="mt-0.5 shrink-0" :class="toast.type === 'succes' ? 'text-emerald-600 dark:text-emerald-400' : (toast.type === 'erreur' ? 'text-red-600 dark:text-red-400' : 'text-zinc-500')">
                <svg x-show="toast.type === 'succes'" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"></path></svg>
                <svg x-show="toast.type !== 'succes'" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            </span>
            <p class="flex-1 text-zinc-800 dark:text-zinc-200" x-text="toast.message"></p>
            <button type="button" @click="$store.toasts.retirer(toast.id)" class="shrink-0 -m-1 p-1 rounded text-zinc-400 hover:text-zinc-700 dark:hover:text-zinc-200" aria-label="Fermer la notification">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"></path></svg>
            </button>
        </div>
    </template>

    {{-- Sans JavaScript : messages affichés en clair --}}
    <noscript>
        @foreach($flash as [$type, $message])
            <div class="pointer-events-auto w-96 px-4 py-3 rounded-xl border bg-white text-sm {{ $type === 'succes' ? 'border-emerald-200' : 'border-red-200' }}">{{ $message }}</div>
        @endforeach
    </noscript>
</div>
