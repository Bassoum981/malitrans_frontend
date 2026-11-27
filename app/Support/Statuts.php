<?php

namespace App\Support;

/**
 * Libellés et styles (badges Tailwind) des énumérations de l'API (voir API.md §8).
 */
final class Statuts
{
    private const BADGE = 'inline-flex items-center px-2.5 py-1 rounded-md text-xs font-medium border ';

    private const COULEURS = [
        'vert' => 'bg-emerald-50 dark:bg-emerald-500/10 text-emerald-700 dark:text-emerald-400 border-emerald-200 dark:border-emerald-500/20',
        'rouge' => 'bg-red-50 dark:bg-red-500/10 text-red-700 dark:text-red-400 border-red-200 dark:border-red-500/20',
        'ambre' => 'bg-amber-50 dark:bg-amber-500/10 text-amber-700 dark:text-amber-400 border-amber-200 dark:border-amber-500/20',
        'bleu' => 'bg-sky-50 dark:bg-sky-500/10 text-sky-700 dark:text-sky-400 border-sky-200 dark:border-sky-500/20',
        'gris' => 'bg-zinc-100 dark:bg-zinc-800 text-zinc-700 dark:text-zinc-300 border-zinc-200 dark:border-zinc-700',
    ];

    /** StatutVehicule */
    public const VEHICULE = [
        'EN_SERVICE' => ['En service', 'vert'],
        'EN_PANNE' => ['En panne', 'rouge'],
        'EN_MAINTENANCE' => ['En maintenance', 'ambre'],
        'AU_DEPOT' => ['Au dépôt', 'gris'],
    ];

    /** StatutTrajet */
    public const TRAJET = [
        'PLANIFIE' => ['Planifié', 'gris'],
        'EN_COURS' => ['En cours', 'bleu'],
        'TERMINE' => ['Terminé', 'vert'],
        'INTERROMPU' => ['Interrompu', 'rouge'],
    ];

    /** StatutBillet */
    public const BILLET = [
        'VALIDE' => ['Valide', 'vert'],
        'ANNULE' => ['Annulé', 'rouge'],
    ];

    /** StatutTitreTransport */
    public const TITRE = [
        'ACTIF' => ['Actif', 'vert'],
        'EXPIRE' => ['Expiré', 'gris'],
        'SUSPENDU' => ['Suspendu', 'rouge'],
    ];

    /** StatutService (service receveur) */
    public const SERVICE = [
        'OUVERT' => ['Ouvert', 'bleu'],
        'CLOTURE' => ['À verser', 'ambre'],
        'VERSE' => ['Versé', 'vert'],
    ];

    /** TypeAnomalie (détectées à la synchronisation du POS, API.md §7.4) */
    public const ANOMALIE = [
        'VENTE_HORS_FENETRE' => ['Vente hors fenêtre', 'ambre'],
        'VENTE_SANS_SERVICE' => ['Vente sans service', 'rouge'],
        'MONTANT_DIFFERENT' => ['Montant différent', 'rouge'],
        'TRANSFERT_NON_JUSTIFIE' => ['Transfert non justifié', 'ambre'],
        'TRANSFERT_MULTIPLE' => ['Transfert multiple', 'rouge'],
        'DELAI_TRANSFERT_DEPASSE' => ['Délai de transfert dépassé', 'ambre'],
        'TRANSFERT_HORS_REGLE' => ['Transfert hors règle', 'ambre'],
        'BILLET_INCONNU' => ['Billet inconnu', 'gris'],
        'BILLET_ANNULE_UTILISE' => ['Billet annulé utilisé', 'rouge'],
        'ABONNEMENT_INVALIDE' => ['Abonnement invalide', 'rouge'],
        'ABONNEMENT_DEJA_PRESENTE' => ['Abonnement déjà présenté', 'ambre'],
    ];

    /** StatutUtilisateur */
    public const UTILISATEUR = [
        'ACTIF' => ['Actif', 'vert'],
        'INACTIF' => ['Inactif', 'gris'],
        'SUSPENDU' => ['Suspendu', 'rouge'],
    ];

    /**
     * @param  array<string, array{0: string, 1: string}>  $enum
     * @return array<string, string> valeur => libellé (pour les <select>)
     */
    public static function options(array $enum): array
    {
        return array_map(fn (array $d) => $d[0], $enum);
    }

    public static function libelle(array $enum, ?string $valeur): string
    {
        return $enum[$valeur][0] ?? ($valeur ?: '—');
    }

    public static function badge(array $enum, ?string $valeur): string
    {
        return self::BADGE.self::COULEURS[$enum[$valeur][1] ?? 'gris'];
    }
}
