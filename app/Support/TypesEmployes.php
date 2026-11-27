<?php

namespace App\Support;

/**
 * Configuration des six types d'employés (API.md §5.2) : libellés, préfixe de matricule,
 * champs spécifiques (formulaires et validation, alignés sur les DTO Spring Boot) et colonne propre au type.
 *
 * Champ : ['label', 'type' (text|number|date|select|url), 'required', 'options', 'placeholder', 'hint', 'mono', 'regle', 'etape']
 */
final class TypesEmployes
{
    private const CATEGORIES_PERMIS = ['B' => 'B · véhicule léger', 'C' => 'C · poids lourd', 'D' => 'D · transport en commun', 'E' => 'E · remorque'];

    public static function tous(): array
    {
        $salaire = fn (bool $obligatoire) => [
            'label' => 'Salaire (FCFA)', 'type' => 'number', 'required' => $obligatoire, 'step' => '500', 'min' => '1',
            'regle' => ($obligatoire ? 'required' : 'nullable').'|numeric|gt:0', 'hint' => $obligatoire ? null : 'Facultatif.',
        ];
        $embauche = [
            'dateEmbauche' => ['label' => 'Date d\'embauche', 'type' => 'date', 'regle' => 'nullable|date'],
            'service' => ['label' => 'Service', 'placeholder' => 'Ex : Exploitation', 'regle' => 'nullable|string|max:100'],
        ];

        return [
            'chauffeurs' => [
                'prefixe' => 'CHF', 'libelle' => 'Chauffeur', 'pluriel' => 'Chauffeurs', 'nouveau' => 'Nouveau chauffeur',
                'description' => 'Comptes conducteurs, permis et informations de service. Le chauffeur démarre et termine ses trajets depuis l\'app.',
                'etape2' => 'Permis & rémunération',
                'champs' => [
                    'numeroPermis' => ['label' => 'Numéro de permis', 'required' => true, 'mono' => true, 'regle' => 'required|string|max:50', 'hint' => 'Doit être unique.'],
                    'categoriePermis' => ['label' => 'Catégorie de permis', 'type' => 'select', 'required' => true, 'options' => self::CATEGORIES_PERMIS, 'defaut' => 'D', 'regle' => 'required|string|max:10'],
                    'dateExpirationPermis' => ['label' => 'Expiration du permis', 'type' => 'date', 'required' => true, 'regle' => 'required|date'],
                    'dateVisiteMedicale' => ['label' => 'Dernière visite médicale', 'type' => 'date', 'regle' => 'nullable|date'],
                    'salaire' => $salaire(true),
                ] + $embauche,
                'colonne' => ['Permis', ['categoriePermis', 'numeroPermis', 'dateExpirationPermis']],
            ],
            'controleurs' => [
                'prefixe' => 'CTR', 'libelle' => 'Contrôleur', 'pluriel' => 'Contrôleurs', 'nouveau' => 'Nouveau contrôleur',
                'description' => 'Receveurs à bord : vente des billets en espèces, contrôle des titres et versement en fin de service.',
                'etape2' => 'Affectation',
                'champs' => [
                    'zone' => ['label' => 'Zone d\'affectation', 'required' => true, 'placeholder' => 'Ex : Bamako Rive droite', 'regle' => 'required|string|max:100'],
                    'photo' => ['label' => 'Photo (URL)', 'type' => 'url', 'hint' => 'Facultatif.', 'regle' => 'nullable|url|max:255'],
                ],
                'colonne' => ['Zone', ['zone']],
                'matriculeFacultatif' => true,
            ],
            'caissiers' => [
                'prefixe' => 'CAI', 'libelle' => 'Caissier', 'pluriel' => 'Caissiers', 'nouveau' => 'Nouveau caissier',
                'description' => 'Agents de guichet : vente des abonnements et réception des versements des receveurs.',
                'etape2' => 'Caisse & rémunération',
                'champs' => [
                    'caisseId' => ['label' => 'Identifiant de caisse', 'mono' => true, 'hint' => 'Généré automatiquement, doit être unique.', 'regle' => 'nullable|string|max:50', 'auto' => 'CAISSE'],
                    'zone' => ['label' => 'Zone / gare', 'required' => true, 'placeholder' => 'Ex : Gare de Sogoniko', 'regle' => 'required|string|max:100'],
                    'salaire' => $salaire(true),
                ] + $embauche,
                'colonne' => ['Caisse & zone', ['caisseId', 'zone']],
            ],
            'mecaniciens' => [
                'prefixe' => 'MEC', 'libelle' => 'Mécanicien', 'pluriel' => 'Mécaniciens', 'nouveau' => 'Nouveau mécanicien',
                'description' => 'Équipe d\'entretien de la flotte.',
                'etape2' => 'Spécialité & rémunération',
                'champs' => [
                    'specialite' => ['label' => 'Spécialité', 'required' => true, 'placeholder' => 'Ex : Moteur, Électronique, Pneumatique', 'regle' => 'required|string|max:100'],
                    'salaire' => $salaire(true),
                ] + $embauche,
                'colonne' => ['Spécialité', ['specialite']],
            ],
            'responsables-flotte' => [
                'prefixe' => 'RFL', 'libelle' => 'Responsable de flotte', 'pluriel' => 'Responsables de flotte', 'nouveau' => 'Nouveau responsable de flotte',
                'description' => 'Gestion des véhicules et de leur état opérationnel.',
                'etape2' => 'Grade & rémunération',
                'champs' => [
                    'grade' => ['label' => 'Grade', 'placeholder' => 'Ex : Chef de parc', 'regle' => 'nullable|string|max:100'],
                    'salaire' => $salaire(false),
                ] + $embauche,
                'colonne' => ['Grade', ['grade']],
            ],
            'agents-exploitation' => [
                'prefixe' => 'AEX', 'libelle' => 'Agent d\'exploitation', 'pluriel' => 'Agents d\'exploitation', 'nouveau' => 'Nouvel agent d\'exploitation',
                'description' => 'Planification des lignes, arrêts et trajets.',
                'etape2' => 'Affectation & rémunération',
                'champs' => [
                    'zone' => ['label' => 'Zone assignée', 'placeholder' => 'Ex : Commune V', 'regle' => 'nullable|string|max:100'],
                    'salaire' => $salaire(false),
                ] + $embauche,
                'colonne' => ['Zone', ['zone']],
            ],
        ];
    }

    public static function existe(string $type): bool
    {
        return array_key_exists($type, self::tous());
    }

    public static function get(string $type): array
    {
        return self::tous()[$type] + ['type' => $type, 'matriculeFacultatif' => false];
    }

    /**
     * Règles de validation Laravel du type (communes + spécifiques).
     */
    public static function regles(string $type, bool $creation): array
    {
        $regles = [
            'nom' => 'required|string|max:100',
            'prenom' => 'required|string|max:100',
            'email' => 'required|email|max:150',
            'telephone' => 'required|string|max:30',
            'motDePasse' => ($creation ? 'required' : 'nullable').'|string|min:6|max:100',
            'matricule' => 'nullable|string|max:50',
        ];

        foreach (self::get($type)['champs'] as $nom => $champ) {
            $regles[$nom] = $champ['regle'];
        }

        return $regles;
    }
}
