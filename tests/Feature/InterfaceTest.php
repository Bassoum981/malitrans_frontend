<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Balisage des comportements d'interface (le JavaScript associé est dans resources/js/app.js).
 */
class InterfaceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withSession(['admin_token' => 'token-de-test', 'admin_user' => ['id' => 1, 'nomComplet' => 'Awa Diarra', 'email' => 'awa@malitrans.ml']]);
    }

    public function test_le_theme_est_applique_avant_le_rendu(): void
    {
        $html = $this->flushSession()->get(route('admin.login'))->assertOk()->getContent();

        $this->assertLessThan(strpos($html, '<link'), strpos($html, "localStorage.getItem('theme')"), 'Le script de thème doit précéder les feuilles de style.');
    }

    public function test_les_messages_flash_deviennent_des_notifications(): void
    {
        Http::fake(['*' => Http::response([])]);

        $this->withSession(['success' => 'Ligne créée.'])->get(route('admin.lignes.index'))
            ->assertOk()->assertSee('$store.toasts.ajouter', false)->assertSee('Ligne créée.', false);
    }

    public function test_erreur_de_champ_affichee_sous_le_champ_et_resumee(): void
    {
        Http::fake(['*' => Http::response([])]);

        // Parcours réel : envoi invalide, retour sur le formulaire avec les erreurs et la saisie conservée.
        $this->from(route('admin.chauffeurs.create'))->followingRedirects()
            ->post(route('admin.chauffeurs.store'), ['email' => 'a@b.ml'])
            ->assertOk()
            ->assertSee('aria-invalid="true" aria-describedby="champ-nom-erreur"', false)
            ->assertSee('id="champ-nom-erreur"', false)
            ->assertSee('champs sont à corriger', false)
            ->assertSee('value="a@b.ml"', false);
    }

    public function test_formulaire_en_etapes_rouvre_l_etape_en_erreur(): void
    {
        Http::fake(['*' => Http::response([])]);

        $this->get(route('admin.chauffeurs.create'))->assertOk()
            ->assertSee('novalidate', false)
            ->assertSee('formulaireEtapes(2, 1)', false)
            ->assertSee('data-etape="2"', false);

        // Étape 1 complète, erreur uniquement sur l'étape 2 : la page rouvre l'étape 2.
        $this->from(route('admin.chauffeurs.create'))->followingRedirects()
            ->post(route('admin.chauffeurs.store'), [
                'nom' => 'Keita', 'prenom' => 'Moussa', 'email' => 'm@m.ml', 'telephone' => '1', 'motDePasse' => 'Secret1',
                'categoriePermis' => 'D', 'dateExpirationPermis' => '2032-01-01', 'salaire' => 100000,
            ])
            ->assertOk()
            ->assertSee('formulaireEtapes(2, 2)', false);
    }

    public function test_les_libelles_sont_relies_aux_champs(): void
    {
        Http::fake(['*' => Http::response([])]);

        $this->get(route('admin.vehicules.create'))->assertOk()
            ->assertSee('for="champ-immatriculation"', false)
            ->assertSee('id="champ-immatriculation"', false);
    }

    public function test_les_actions_sensibles_demandent_confirmation(): void
    {
        Http::fake(['*/admin/employes/chauffeurs' => Http::response([[
            'id' => 9, 'nom' => 'Keita', 'prenom' => 'Moussa', 'email' => 'm@m.ml', 'telephone' => '1', 'matricule' => 'CHF-001',
            'categoriePermis' => 'D', 'numeroPermis' => 'P1', 'dateExpirationPermis' => '2020-01-01', 'statut' => 'ACTIF',
        ]])]);

        $this->get(route('admin.chauffeurs.index'))->assertOk()
            ->assertSee('data-confirm="Supprimer Moussa Keita', false)
            ->assertSee('data-confirm-title="Suspendre le compte"', false)
            ->assertSee('expiré')                     // permis expiré signalé
            ->assertSee('rechercheTableau()', false)  // recherche instantanée
            ->assertDontSee('confirm(\'', false);     // plus de window.confirm natif
    }

    public function test_menu_marque_la_page_courante(): void
    {
        Http::fake(['*' => Http::response([])]);

        $this->get(route('admin.vehicules.index'))->assertOk()
            ->assertSee('aria-current="page"', false)
            ->assertSee('Aller au contenu')
            ->assertSee('Awa Diarra');
    }

    public function test_aucune_vue_n_utilise_la_confirmation_native(): void
    {
        $fichiers = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(resource_path('views')));

        foreach ($fichiers as $fichier) {
            if ($fichier->isFile() && str_ends_with($fichier->getFilename(), '.blade.php')) {
                $this->assertStringNotContainsString('return confirm(', file_get_contents($fichier->getPathname()), $fichier->getPathname());
            }
        }
    }
}
