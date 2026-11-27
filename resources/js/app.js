/**
 * Back-office MaliTrans : comportements globaux de l'interface (Alpine.js).
 *
 * - Confirmation stylée des formulaires `data-confirm` (remplace window.confirm)
 * - Protection contre la double soumission (boutons désactivés pendant l'envoi)
 * - Formulaires en plusieurs étapes validés étape par étape
 * - Recherche instantanée dans les tableaux, raccourci « / »
 * - Notifications (toasts)
 * - Barre de chargement entre les pages
 */
import Alpine from 'alpinejs';
import collapse from '@alpinejs/collapse';
import focus from '@alpinejs/focus';
import qrcode from 'qrcode-generator';

window.Alpine = Alpine;
window.qrcode = qrcode; // utilisé par la modale QR des abonnements

Alpine.plugin([collapse, focus]);

const normaliser = (texte) => (texte || '').normalize('NFD').replace(/\p{Diacritic}/gu, '').toLowerCase().replace(/\s+/g, ' ').trim();
const champs = (racine) => [...racine.querySelectorAll('input, select, textarea')].filter((c) => !c.disabled && c.type !== 'hidden');

// ---------------------------------------------------------------------------
// Notifications
// ---------------------------------------------------------------------------
Alpine.store('toasts', {
    liste: [],
    suivant: 0,
    ajouter(type, message, duree = type === 'erreur' ? 8000 : 5000) {
        if (!message) return;
        const id = ++this.suivant;
        this.liste.push({ id, type, message });
        if (duree) setTimeout(() => this.retirer(id), duree);
    },
    retirer(id) {
        this.liste = this.liste.filter((t) => t.id !== id);
    },
});

// ---------------------------------------------------------------------------
// Confirmation des actions sensibles : <form data-confirm="Message" data-confirm-title="…" data-confirm-label="…" data-confirm-variant="danger">
// ---------------------------------------------------------------------------
Alpine.store('confirmation', {
    ouverte: false,
    titre: '',
    message: '',
    libelle: 'Confirmer',
    variante: 'danger',
    formulaire: null,
    ouvrir(formulaire) {
        const d = formulaire.dataset;
        Object.assign(this, {
            formulaire,
            titre: d.confirmTitle || 'Confirmer l’action',
            message: d.confirm,
            libelle: d.confirmLabel || 'Confirmer',
            variante: d.confirmVariant || 'danger',
            ouverte: true,
        });
    },
    valider() {
        const formulaire = this.formulaire;
        this.ouverte = false;
        if (!formulaire) return;
        formulaire.dataset.confirme = '1';
        formulaire.requestSubmit();
    },
});

document.addEventListener('submit', (e) => {
    const formulaire = e.target;
    if (formulaire.dataset.confirm && formulaire.dataset.confirme !== '1') {
        e.preventDefault();
        e.stopImmediatePropagation();
        Alpine.store('confirmation').ouvrir(formulaire);
    }
}, true); // phase de capture : avant les gestionnaires Alpine et l'anti double soumission

// ---------------------------------------------------------------------------
// Anti double soumission
// ---------------------------------------------------------------------------
document.addEventListener('submit', (e) => {
    const formulaire = e.target;
    if (e.defaultPrevented) return;
    if (formulaire.dataset.envoi === '1') {
        e.preventDefault();
        return;
    }
    // Les formulaires GET (filtres) restent réutilisables immédiatement.
    if ((formulaire.method || 'get').toLowerCase() === 'get') return;

    formulaire.dataset.envoi = '1';
    formulaire.querySelectorAll('button[type="submit"], button:not([type])').forEach((bouton) => {
        bouton.disabled = true;
        bouton.setAttribute('aria-busy', 'true');
    });
    document.dispatchEvent(new CustomEvent('chargement:debut'));
});

// Retour arrière (cache du navigateur) : réactiver les formulaires.
window.addEventListener('pageshow', () => {
    document.querySelectorAll('form[data-envoi="1"]').forEach((formulaire) => {
        delete formulaire.dataset.envoi;
        delete formulaire.dataset.confirme;
        formulaire.querySelectorAll('[aria-busy="true"]').forEach((b) => {
            b.disabled = false;
            b.removeAttribute('aria-busy');
        });
    });
    document.dispatchEvent(new CustomEvent('chargement:fin'));
});

// ---------------------------------------------------------------------------
// Formulaire en plusieurs étapes : <form novalidate x-data="formulaireEtapes(2, 1)" @submit="verifier($event)">
// Chaque panneau porte data-etape="n". On ne passe à l'étape suivante que si la courante est valide ;
// à l'envoi, on revient sur la première étape qui contient un champ invalide.
// ---------------------------------------------------------------------------
Alpine.data('formulaireEtapes', (total = 2, initiale = 1) => ({
    etape: initiale,
    total,
    panneau(n) {
        return this.$root.querySelector(`[data-etape="${n}"]`);
    },
    premierInvalide(n) {
        return champs(this.panneau(n)).find((c) => !c.checkValidity());
    },
    suivant() {
        const invalide = this.premierInvalide(this.etape);
        if (invalide) {
            invalide.reportValidity();
            return;
        }
        this.aller(this.etape + 1);
    },
    precedent() {
        this.aller(this.etape - 1);
    },
    aller(n) {
        this.etape = Math.max(1, Math.min(this.total, n));
        this.$nextTick(() => champs(this.panneau(this.etape))[0]?.focus());
    },
    verifier(e) {
        for (let n = 1; n <= this.total; n++) {
            const invalide = this.premierInvalide(n);
            if (invalide) {
                e.preventDefault();
                this.etape = n;
                this.$nextTick(() => invalide.reportValidity());
                return;
            }
        }
    },
}));

// ---------------------------------------------------------------------------
// Recherche instantanée dans un tableau (<x-table searchable>) : filtre les lignes sur data-recherche ou leur texte.
// ---------------------------------------------------------------------------
Alpine.data('rechercheTableau', () => ({
    terme: '',
    visibles: 0,
    init() {
        this.$watch('terme', () => this.filtrer());
        this.$nextTick(() => this.filtrer());
    },
    filtrer() {
        const terme = normaliser(this.terme);
        let visibles = 0;
        this.$refs.corps.querySelectorAll(':scope > tr').forEach((ligne) => {
            if (ligne.hasAttribute('data-vide')) {
                ligne.hidden = terme !== '';
                return;
            }
            const correspond = !terme || normaliser(ligne.dataset.recherche ?? ligne.textContent).includes(terme);
            ligne.hidden = !correspond;
            if (correspond) visibles++;
        });
        this.visibles = visibles;
    },
}));

// Raccourci « / » : focus sur la recherche de la page.
document.addEventListener('keydown', (e) => {
    if (e.key !== '/' || e.ctrlKey || e.metaKey || e.altKey) return;
    const cible = e.target;
    if (cible.isContentEditable || ['INPUT', 'TEXTAREA', 'SELECT'].includes(cible.tagName)) return;
    const recherche = document.querySelector('[data-raccourci-recherche]');
    if (recherche) {
        e.preventDefault();
        recherche.focus();
        recherche.select();
    }
});

// ---------------------------------------------------------------------------
// Barre de chargement : navigation par lien interne ou envoi de formulaire.
// ---------------------------------------------------------------------------
Alpine.data('barreChargement', () => ({
    actif: false,
    init() {
        document.addEventListener('chargement:debut', () => (this.actif = true));
        document.addEventListener('chargement:fin', () => (this.actif = false));
        document.addEventListener('click', (e) => {
            const lien = e.target.closest('a[href]');
            if (!lien || e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || lien.target === '_blank') return;
            const url = new URL(lien.href, location.href);
            const telechargement = lien.hasAttribute('download') || url.pathname.endsWith('.csv');
            if (url.origin === location.origin && !telechargement && url.href.split('#')[0] !== location.href.split('#')[0]) {
                this.actif = true;
            }
        });
    },
}));

Alpine.start();
