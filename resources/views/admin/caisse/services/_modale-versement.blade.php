{{--
    Modale de saisie d'un versement (POST /services-receveur/{id}/versement).
    Parent attendu : x-data="versement()" (défini ci-dessous, une seule fois par page).
--}}
<x-modal show="versementOpen" title="Recevoir le versement">
    <p class="text-sm text-zinc-500 dark:text-zinc-400 -mt-3">Espèces remises par <span class="font-medium text-zinc-700 dark:text-zinc-300" x-text="receveur"></span>.</p>

    <form :action="url" method="POST" class="space-y-4 mt-5">
        @csrf
        <div class="grid grid-cols-2 gap-4">
            <div>
                <div class="block text-xs font-medium text-zinc-600 dark:text-zinc-400 mb-1.5">Montant attendu</div>
                <div class="px-3.5 py-2.5 rounded-xl bg-zinc-100 dark:bg-zinc-800 text-sm font-mono font-semibold tabular-nums text-zinc-900 dark:text-zinc-100" x-text="fcfa(encaisse)"></div>
            </div>
            <x-input name="montantRemis" type="number" label="Montant compté (FCFA)" min="0" step="5" required mono x-model.number="remis" x-ref="remis" />
        </div>

        <div class="flex items-center justify-between px-4 py-3 rounded-xl border text-sm transition-colors" aria-live="polite"
             :class="ecart === 0 ? 'bg-emerald-50 dark:bg-emerald-500/10 border-emerald-200 dark:border-emerald-500/20 text-emerald-700 dark:text-emerald-400' : 'bg-amber-50 dark:bg-amber-500/10 border-amber-200 dark:border-amber-500/20 text-amber-700 dark:text-amber-400'">
            <span x-text="ecart === 0 ? 'Caisse juste' : (ecart < 0 ? 'Manquant' : 'Excédent')"></span>
            <span class="font-mono font-semibold tabular-nums" x-text="(ecart > 0 ? '+' : '') + fcfa(ecart)"></span>
        </div>

        <div>
            <label for="champ-commentaire-versement" class="block text-xs font-medium text-zinc-600 dark:text-zinc-400 mb-1.5">
                Commentaire <span x-show="ecart !== 0" class="text-amber-600 dark:text-amber-400">(obligatoire : écart à justifier)</span>
            </label>
            <textarea id="champ-commentaire-versement" name="commentaire" rows="2" maxlength="500" :required="ecart !== 0" placeholder="Ex : Monnaie manquante"
                      class="w-full bg-zinc-50 dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 rounded-xl px-3.5 py-2.5 text-zinc-900 dark:text-zinc-100 text-sm placeholder:text-zinc-400 focus:outline-none focus:ring-2 focus:border-zinc-500 focus:ring-zinc-500/15"></textarea>
        </div>

        <x-modal-actions show="versementOpen" class="mt-2!"><x-button>Valider le versement</x-button></x-modal-actions>
    </form>
</x-modal>

@once
    <script>
        function versement() {
            return {
                versementOpen: false, url: '', receveur: '', encaisse: 0, remis: 0,
                get ecart() { return Math.round(((Number(this.remis) || 0) - this.encaisse) * 100) / 100; },
                ouvrirVersement(url, receveur, encaisse) {
                    Object.assign(this, { url, receveur, encaisse: Number(encaisse) || 0, remis: Number(encaisse) || 0, versementOpen: true });
                    this.$nextTick(() => this.$refs.remis?.select());
                },
                fcfa(m) { return new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 0 }).format(m) + ' FCFA'; },
            };
        }
    </script>
@endonce
