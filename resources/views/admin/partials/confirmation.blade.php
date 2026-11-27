{{--
    Fenêtre de confirmation globale des formulaires marqués data-confirm (voir resources/js/app.js).
    <form data-confirm="Suspendre ce compte ?" data-confirm-title="Suspendre" data-confirm-label="Suspendre" data-confirm-variant="danger">
--}}
<div x-data>
    <x-modal show="$store.confirmation.ouverte" width="md">
        <div class="flex items-start gap-4">
            <div class="w-10 h-10 shrink-0 rounded-xl flex items-center justify-center"
                 :class="$store.confirmation.variante === 'danger' ? 'bg-red-50 dark:bg-red-500/10 text-red-600 dark:text-red-400' : 'bg-zinc-100 dark:bg-zinc-800 text-zinc-600 dark:text-zinc-300'">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
            </div>
            <div>
                <h3 class="text-lg font-semibold text-zinc-900 dark:text-zinc-100" x-text="$store.confirmation.titre"></h3>
                <p class="text-sm text-zinc-500 dark:text-zinc-400 mt-1" x-text="$store.confirmation.message"></p>
            </div>
        </div>
        <div class="flex justify-end gap-3 mt-6">
            <x-button type="button" variant="secondary" @click="$store.confirmation.ouverte = false">Annuler</x-button>
            <button type="button" @click="$store.confirmation.valider()"
                    class="inline-flex items-center justify-center gap-2 px-4 py-2.5 text-sm rounded-xl font-medium transition shadow-sm"
                    :class="$store.confirmation.variante === 'danger' ? 'bg-red-600 hover:bg-red-500 text-white' : 'bg-zinc-900 dark:bg-zinc-100 hover:bg-zinc-800 dark:hover:bg-white text-zinc-50 dark:text-zinc-950'"
                    x-text="$store.confirmation.libelle"></button>
        </div>
    </x-modal>
</div>
