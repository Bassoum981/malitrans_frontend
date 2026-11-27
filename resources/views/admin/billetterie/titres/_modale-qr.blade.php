{{--
    Modale d'affichage du QR signé d'un abonnement (format MT1, valable 48 h), dessiné dans le navigateur.
    Parent attendu : x-data="qrAbonnement()".
--}}
<x-modal show="qrOpen" width="sm" class="text-center" data-imprimable>
    <x-slot:title>Abonnement <span class="font-mono" x-text="code"></span></x-slot:title>
    <p class="text-xs text-zinc-500 dark:text-zinc-400 -mt-3">QR signé à présenter au contrôle.</p>

    <div class="mt-5 mx-auto w-64 h-64 rounded-xl bg-white border border-zinc-200 flex items-center justify-center p-3">
        <div x-show="chargement" class="w-8 h-8 rounded-full border-2 border-zinc-300 border-t-zinc-900 animate-spin" role="status" aria-label="Chargement du QR"></div>
        <p x-show="erreur" x-cloak class="text-sm text-red-600" x-text="erreur"></p>
        <div x-show="svg" x-cloak x-html="svg" class="w-full h-full [&>svg]:w-full [&>svg]:h-full" role="img" :aria-label="'QR de l\'abonnement ' + code"></div>
    </div>

    <p x-show="expireLe" x-cloak class="text-xs text-zinc-500 dark:text-zinc-400 mt-4">Expire le <span class="font-mono" x-text="expireLe"></span>, à rafraîchir ensuite.</p>

    <div class="flex justify-center gap-3 mt-6 print:hidden">
        <x-button type="button" variant="secondary" @click="qrOpen = false">Fermer</x-button>
        <x-button type="button" x-show="svg" @click="imprimer()">Imprimer</x-button>
    </div>
</x-modal>

@once
    <script>
        function qrAbonnement() {
            return {
                qrOpen: false, chargement: false, erreur: '', svg: '', code: '', expireLe: '',
                async ouvrir(url, code) {
                    Object.assign(this, { qrOpen: true, chargement: true, erreur: '', svg: '', code, expireLe: '' });
                    try {
                        const reponse = await fetch(url, { headers: { 'Accept': 'application/json' } });
                        const data = await reponse.json();
                        if (!reponse.ok) throw new Error(data.message || 'QR indisponible.');
                        const qr = window.qrcode(0, 'M');
                        qr.addData(data.qrCode);
                        qr.make();
                        this.svg = qr.createSvgTag({ cellSize: 4, margin: 0, scalable: true });
                        this.expireLe = data.expireLe ? new Date(data.expireLe).toLocaleString('fr-FR') : '';
                    } catch (e) {
                        this.erreur = e.message || 'QR indisponible.';
                    } finally {
                        this.chargement = false;
                    }
                },
                imprimer() {
                    document.body.classList.add('impression-modale');
                    window.print();
                    document.body.classList.remove('impression-modale');
                },
            };
        }
    </script>
@endonce
