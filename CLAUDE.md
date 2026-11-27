# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Vue d'ensemble

`mali_trans_front` est le **back-office web (admin) de MaliTrans**, en Laravel 13 / PHP 8.3+. Ce projet ne possède **aucune donnée métier en propre** : c'est un client Blade qui consomme une **API REST Spring Boot** séparée (dépôt distinct). Les migrations locales (`users`, `cache`, `jobs`) sont celles du squelette Laravel ; il n'y a pas de modèles Eloquent métier, et il ne faut pas en créer : toute lecture ou écriture passe par l'API.

## Commandes

```bash
composer setup           # install complet : deps, .env, key, migrate, npm install + build
composer dev             # serveur de dev (php artisan dev : serveur + Vite)
npm run dev              # Vite seul (HMR)
npm run build            # build des assets
composer test            # config:clear + php artisan test
php artisan test --filter=NomDuTest              # un seul test
php artisan test tests/Feature/ExampleTest.php   # un seul fichier
vendor/bin/pint          # formatage PHP (Laravel Pint)
php artisan route:list --path=admin
```

Les tests tournent en SQLite `:memory:` (voir `phpunit.xml`). L'API Spring Boot n'y est pas disponible : `tests/TestCase.php` active `Http::preventStrayRequests()`, donc chaque appel doit être simulé avec `Http::fake()`.

## Architecture

**Flux d'une requête :** route `admin.*` → middleware `admin.auth` → contrôleur `Admin\*` → `App\Services\MaliTransApiService` → API Spring Boot → tableau JSON passé à une vue Blade.

- **`app/Services/MaliTransApiService.php`** : unique passerelle vers le backend. L'URL de base vient de `config('services.springboot.url')` (variable d'env `SPRING_BOOT_API_URL`, par défaut `http://localhost:8080/api`). Le service ajoute le JWT `Session::get('admin_token')` en Bearer, `acceptJson()` et un timeout de 10 s. Il expose `get/post/put/patch/delete` (qui renvoient une `Illuminate\Http\Client\Response`) et `telecharger()` pour les exports CSV.
- **Authentification** (`AdminAuthController`) : `POST /auth/connexion` sur l'API avec `{email, motDePasse}`. Le token (`token` ou `accessToken`) est stocké en session dans `admin_token`, et la réponse complète dans `admin_user`. Le guard Laravel `auth` n'est pas utilisé : `EnsureAdminAuthenticated` (alias `admin.auth`, déclaré dans `bootstrap/app.php`) vérifie seulement la présence de `admin_token` en session.
- **Contrat de l'API** : voir **`API.md`** à la racine (endpoints, rôles, payloads, pagination `{contenu, page, taille, totalElements, totalPages}`, format d'erreur `{message, validationErrors}`, énumérations). Une requête sans token ou avec un token expiré renvoie `403`, pas `401`. Swagger : `http://localhost:8080/swagger-ui.html`.
- **Contrôleurs** (`app/Http/Controllers/Admin/`) : tous injectent `MaliTransApiService`. Il ne faut jamais appeler `Http::` directement.
  - Listes : `$this->api->liste($resp)` (tableau simple ou page `{contenu}`) ; pour la pagination, `$this->api->page($resp)`.
  - Erreurs : `back()->withErrors($this->api->erreurs($response, 'message par défaut'))->withInput()`.
  - Session expirée (403 avec JWT expiré) : `ApiSessionExpireeException`, qui redirige vers la connexion.
  - API injoignable : `ConnectionException`, rendue dans `bootstrap/app.php` (vue `admin.erreur-api`).
- **Connexion** : seul `ROLE_ADMIN` est accepté (`AdminAuthController::ROLES_AUTORISES`).
  - `AdminEmployeController` : contrôleur générique pour les 6 types d'employés (`chauffeurs`, `caissiers`, `mecaniciens`, `responsables-flotte`, `agents-exploitation`, `controleurs`). Le type vient de la route (`->defaults('type', …)`, boucle dans `routes/web.php`) et se lit via `type()`. Il ne faut pas l'ajouter à la signature des méthodes, car les paramètres de route sont passés par position. Libellés, champs, règles et préfixe de matricule de chaque type : `App\Support\TypesEmployes`.
  - `VehiculeAdminController` : véhicules, avec changement d'état rapide (`PATCH /etat`).
  - `AffectationAdminController` : trajets paginés et filtrés, cycle de vie (`/trajets/{id}/demarrer|terminer|interrompre`) et page « À réaffecter ».
  - `LigneAdminController` : lignes, plus leurs arrêts (page `lignes.show`).
  - `Billetterie\BilletController` : billets **consultés par trajet** et annulation avec motif. La vente se fait à bord par le receveur (`POST /billets/acheter`, rôle CTR) : elle n'existe pas au back-office.
  - `Billetterie\TitreTransportController` (abonnements : souscription, suspension, QR signé en JSON pour la modale) et `Billetterie\OffreAbonnementController` (une seule offre active à la fois, règle côté API).
  - `Caisse\ServiceReceveurController` : services receveur par statut, clôture et versement (commentaire obligatoire en cas d'écart). `AppareilAdminController` : terminaux POS (enrôlement avec vérification de la clé Ed25519 X.509, révocation).
  - `TableauDeBordController` (route `admin.dashboard`, un seul appel à `/rapports/tableau-de-bord`) et `RapportController` (recettes, écarts, anomalies, exports CSV relayés tels quels via `MaliTransApiService::telecharger()`, 92 jours maximum).
  - `PassagerAdminController` (liste, création en agence via `/auth/passagers/inscription`, fiche avec abonnements et billets) et `UtilisateurAdminController` (suspension ou réactivation de tout compte, partiel `admin.partials.statut-compte`).
- **Convention des contrôleurs** :
  - Valider avec `$request->validate()`, puis construire un payload en **camelCase** (le format attendu par Spring Boot, ex. `affectationId`, `modePaiement`) en convertissant explicitement les types (`(int)`, `null`).
  - En lecture : `$resp->successful() ? $resp->json() : []`.
  - En cas d'échec : `back()->withInput()->with('error', $response->json('message') ?? '…')`.
  - En cas de succès : `redirect()->route(...)->with('success', '…')`.
- **Identifiants métier automatiques** : `App\Support\GenerateurIdentifiant::suivant()` calcule le prochain numéro d'une série (matricule `CHF-001`, caisse `CAISSE-001`…) à partir de la liste renvoyée par l'API. La valeur est pré-remplie dans `create()` et regénérée dans `store()` si le champ arrive vide.
- **Énumérations de l'API** (statuts véhicule, trajet, utilisateur) : libellés et badges dans `App\Support\Statuts` (`Statuts::badge(Statuts::TRAJET, $statut)`). Pagination des listes : `@include('admin.partials.pagination', ['pagination' => $page])`.
- **Routes** (`routes/web.php`) : tout est sous `prefix('admin')->name('admin.')`. Il n'y a pas de `Route::resource` : chaque route est déclarée à la main (`index`, `create`, `store`, `update`, `destroy`), sans `edit` dédiée. Les paramètres s'appellent `{id}` (les IDs viennent de l'API, pas de route model binding).

## Frontend

- **Composants Blade** (`resources/views/components/`) : à utiliser plutôt que des classes Tailwind recopiées.
  - Formulaires : `<x-input>`, `<x-select>`, `<x-textarea>`, `<x-checkbox>`. Le libellé est relié au champ, l'erreur s'affiche sous le champ et `old()` est géré. Avec `x-model`, le champ est lié à Alpine : pas de `old()` ni d'erreur affichée.
  - Actions : `<x-button>` (variantes primary, secondary, outline, danger, danger-ghost) et `<x-action>` (lien ou bouton texte dans un tableau).
  - Structure : `<x-page-header>`, `<x-card>`, `<x-stat>`, `<x-table :columns searchable>`, `<x-empty-row>`, `<x-badge :enum>`, `<x-modal show="variableAlpine">`, `<x-modal-actions>`, `<x-stepper>`.
- **Pièges Blade** :
  - Dans un attribut de composant, ne pas utiliser `@json`/`@js` : écrire `x-on:click="f({{ Js::from($x) }})"`.
  - `:required="false"` laisse la clé dans les attributs : tester la valeur avec `$attributes->get()`.
  - Une balise `<x-…>` écrite dans une chaîne PHP est quand même compilée.
- **JS global** (`resources/js/app.js`, Alpine + plugins Focus et Collapse, installés via npm, pas de CDN) :
  - `<form data-confirm="…" data-confirm-title data-confirm-label data-confirm-variant>` : confirmation stylée. Ne pas utiliser `confirm()`.
  - Anti double soumission : les formulaires POST désactivent leurs boutons pendant l'envoi.
  - `formulaireEtapes(n, etapeInitiale)` : formulaire en plusieurs étapes (`novalidate`, panneaux `data-etape`, `@submit="verifier($event)"`), avec retour sur l'étape en erreur.
  - `rechercheTableau()` (via `<x-table searchable>`, sur `data-recherche` des `<tr>`) : recherche instantanée, raccourci `/`.
  - `Alpine.store('toasts')` : notifications. Les messages flash `success` et les erreurs `api` deviennent des toasts ; les autres erreurs de champ sont résumées en haut de page.
- **Thème** : `admin/partials/head.blade.php` applique la classe `.dark` avant le rendu (pas de flash blanc). Tailwind CSS v4 est configuré dans `resources/css/app.css` (sans `tailwind.config.js`). Le modificateur important s'écrit en suffixe (`mt-0!`).
- **Menu** : configuration dans `admin/partials/navigation.blade.php`. Les sections sont repliables et leur état est mémorisé dans `localStorage`.
- Les employés utilisent deux vues génériques (`admin/employes/index|create`), pilotées par `App\Support\TypesEmployes`.
- Après une modification JS ou CSS : `npm run build`. Les tests utilisent le manifeste `public/build`.
- L'interface et les messages sont en français.

## État du projet (au 27/11/2026)

### Fait
- **Couverture de l'API admin** : tous les endpoints de `API.md` destinés au back-office sont branchés. Les seuls endpoints non couverts sont réservés aux apps terrain : vente à bord, contrôle, ouverture de service et synchronisation POS, trajets du chauffeur.
  - Auth : connexion, session expirée, API injoignable.
  - 6 types d'employés, avec suspension et réactivation des comptes.
  - Lignes et arrêts. Véhicules, avec changement d'état.
  - Trajets : paginés et filtrés, démarrer / terminer / interrompre, réaffectation.
  - Billets : consultation par trajet, annulation avec motif.
  - Abonnements (souscription, QR, suspension), offres, passagers.
  - Services receveur et versements. Terminaux POS.
  - Tableau de bord, recettes, écarts, anomalies, exports CSV.
- **Identifiants générés automatiquement** :
  - matricules `CHF-001`, `CTR-001`… et caisses `CAISSE-001` ;
  - lignes `L-01`, bus `B-01`, terminaux `P01` ;
  - ordre des arrêts, heure d'arrivée d'un trajet.
- **UX** :
  - composants Blade, erreurs sous chaque champ, formulaires en étapes avec validation par étape ;
  - confirmations stylées (`data-confirm`), protection contre la double soumission, notifications ;
  - menu repliable et version mobile, recherche instantanée (`/`), états vides, barre de chargement, thème sans flash blanc ;
  - page de connexion au même thème.
- **Backend Spring Boot** (dépôt `sprint-boot/malitrans`) : le mot de passe est facultatif en PUT (employés, passagers), via le groupe de validation `ValidationCreation`. Elle est poussée sur la branche `fix/mot-de-passe-facultatif-en-modification` (commit `19c9202`), à fusionner dans `main`.
- **Tests** : 94 tests PHPUnit, API simulée avec `Http::fake()`. Parcours de fumée réel : 28 pages en 200 avec la vraie API.

### Reste à faire
- **Tester les interactions JS dans un navigateur** : fenêtres, toasts, recherche, étapes, menu mobile, thème. Seul le rendu serveur a été vérifié. Il n'y a aucun test navigateur automatisé (Dusk ou Playwright).
- **Fusionner les branches** `feat/back-office-admin-complet` (front) et `fix/mot-de-passe-facultatif-en-modification` (backend). Le front suppose que la correction du backend est déployée.
- **Rôles du back-office** : seul `ROLE_ADMIN` peut se connecter. `ROLE_CAISSIER`, `AGENT_EXPLOITATION` et `RESPONSABLE_FLOTTE` sont prévus par l'API, mais il faudrait un menu et des routes filtrés par rôle.
- **Limites de l'API** à lever côté backend :
  - `GET /services-receveur` n'a ni pagination ni filtre de date ;
  - il n'existe pas de recherche serveur : la recherche des listes paginées (passagers, abonnements) ne porte que sur la page courante ;
  - la liste de souscription ne propose que 100 passagers au maximum.
- **Tableau de bord** : il n'est pas entièrement migré vers les composants (`x-stat`, `x-card`).
- **Déploiement** : prévoir `npm ci && npm run build`, à cause des nouvelles dépendances `alpinejs`, `@alpinejs/focus`, `@alpinejs/collapse` et `qrcode-generator`.
- **Sécurité** : `API.md` contient le compte admin de développement. Vérifier qu'il est bien désactivé ou changé en production.
- **Laravel Boost** : non installé (voir ci-dessous).

## Laravel Boost

`AGENTS.md` contient encore le bootstrap Laravel Boost (`composer require laravel/boost --dev && php artisan boost:install`). Boost n'est pas installé pour l'instant. Si on l'installe, il régénère des guidelines qu'il faudra fusionner avec ce fichier.
