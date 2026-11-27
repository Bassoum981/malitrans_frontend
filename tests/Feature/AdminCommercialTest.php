<?php

namespace Tests\Feature;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AdminCommercialTest extends TestCase
{
    private const TRAJET = [
        'id' => 3, 'date' => '2030-01-15', 'heureDebut' => '10:00:00', 'heureFin' => '11:00:00', 'statut' => 'EN_COURS',
        'numeroLigne' => 'L-28', 'nomLigne' => 'Ligne 28', 'numeroBusVehicule' => 'B-02',
    ];

    private const BILLET = [
        'id' => 1, 'numeroBillet' => 'MLT-2026-9A07B5C2', 'dateEmission' => '2030-01-15T10:00:00', 'statut' => 'VALIDE',
        'montantPaye' => 300.0, 'modePaiement' => 'ESPECES', 'referencePaiement' => 'PAY-78919FB2', 'passagerId' => null,
        'passagerNomComplet' => 'Passager ponctuel', 'affectationId' => 3, 'ligneNumero' => 'L-28', 'dateTrajet' => '2030-01-15',
        'heureDebut' => '10:00:00', 'motifAnnulation' => null, 'horsLigne' => false,
    ];

    private const TITRE = [
        'id' => 1, 'codeTitre' => 'PASS-2026-0EA4BEA1', 'dateDebut' => '2030-01-15T10:00:00', 'dateFin' => '2030-02-14T10:00:00',
        'montantPaye' => 5000.0, 'statut' => 'ACTIF', 'valideActuellement' => true, 'passagerId' => 60,
        'passagerNomComplet' => 'Awa Traoré', 'modePaiement' => 'ESPECES', 'referencePaiement' => 'PAY-PASS-AEA04C5D',
    ];

    private const PASSAGER = ['id' => 60, 'email' => 'awa@test.ml', 'nom' => 'Traoré', 'prenom' => 'Awa', 'telephone' => '+22370000001',
        'adresse' => null, 'cni' => null, 'role' => 'ROLE_PASSAGER', 'statut' => 'ACTIF'];

    private const OFFRE = ['id' => 2, 'libelle' => 'Pass mensuel', 'prix' => 5000.0, 'dureeJours' => 30, 'actif' => true, 'dateModification' => '2030-01-10T09:00:00'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->withSession(['admin_token' => 'token-de-test', 'admin_user' => ['id' => 1, 'nomComplet' => 'Admin Test']]);
    }

    private function page(array $contenu): array
    {
        return ['contenu' => $contenu, 'page' => 0, 'taille' => 20, 'totalElements' => count($contenu), 'totalPages' => 1];
    }

    // ------------------------------------------------------------------ Billets

    public function test_billets_d_un_trajet_avec_synthese(): void
    {
        Http::fake([
            '*/admin/affectations?*' => Http::response($this->page([self::TRAJET])),
            '*/billets/trajet/3' => Http::response([self::BILLET, ['statut' => 'ANNULE', 'motifAnnulation' => 'Erreur'] + self::BILLET]),
        ]);

        $this->get(route('admin.billetterie.billets.index', ['date' => '2030-01-15', 'affectationId' => 3]))
            ->assertOk()->assertSee('MLT-2026-9A07B5C2')->assertSee('300 FCFA')->assertSee('Annulé')->assertSee('Erreur');

        Http::assertSent(fn (Request $r) => str_contains($r->url(), '/admin/affectations?') && $r['date'] === '2030-01-15');
    }

    public function test_billets_sans_trajet_choisi_n_appelle_pas_l_api_billets(): void
    {
        Http::fake(['*/admin/affectations?*' => Http::response($this->page([self::TRAJET]))]);

        $this->get(route('admin.billetterie.billets.index'))->assertOk()->assertSee('Choisissez une date puis un trajet');
        Http::assertNotSent(fn (Request $r) => str_contains($r->url(), '/billets/'));
    }

    public function test_la_vente_au_back_office_n_existe_plus(): void
    {
        $this->post('/admin/billetterie/billets', [])->assertStatus(405);
    }

    public function test_annulation_avec_motif(): void
    {
        Http::fake(['*/billets/1/annuler' => Http::response(['statut' => 'ANNULE'] + self::BILLET)]);

        $this->post(route('admin.billetterie.billets.annuler', 1), ['motif' => ' Double vente '])->assertSessionHas('success');
        Http::assertSent(fn (Request $r) => $r->method() === 'POST' && $r->data() === ['motif' => 'Double vente']);
    }

    public function test_annulation_sans_motif_refusee(): void
    {
        Http::fake();
        $this->post(route('admin.billetterie.billets.annuler', 1), ['motif' => ''])->assertSessionHasErrors('motif');
        Http::assertNothingSent();
    }

    // ------------------------------------------------------------------ Abonnements & offres

    public function test_liste_des_abonnements_avec_offre_active(): void
    {
        Http::fake([
            '*/titres-transport?*' => Http::response($this->page([self::TITRE])),
            '*/configurations-abonnement/active' => Http::response(self::OFFRE),
            '*/auth/passagers?*' => Http::response($this->page([self::PASSAGER])),
        ]);

        $this->get(route('admin.billetterie.titres.index'))->assertOk()
            ->assertSee('PASS-2026-0EA4BEA1')->assertSee('Souscrire · 5 000 FCFA')->assertSee('Awa Traoré');
    }

    public function test_sans_offre_active_la_souscription_est_masquee(): void
    {
        Http::fake([
            '*/titres-transport?*' => Http::response($this->page([])),
            '*/configurations-abonnement/active' => Http::response(['message' => 'Aucune offre active'], 404),
            '*/auth/passagers?*' => Http::response($this->page([])),
        ]);

        $this->get(route('admin.billetterie.titres.index'))->assertOk()->assertSee('Aucune offre d\'abonnement active', false);
    }

    public function test_souscription(): void
    {
        Http::fake(['*/titres-transport/souscrire' => Http::response(self::TITRE, 201)]);

        $this->post(route('admin.billetterie.titres.store'), ['passagerId' => '60'])
            ->assertSessionHas('success', 'Abonnement PASS-2026-0EA4BEA1 souscrit pour Awa Traoré (5 000 FCFA), valable jusqu’au 14/02/2030 10:00.');
        Http::assertSent(fn (Request $r) => $r->data() === ['passagerId' => 60]);
    }

    public function test_suspension_reactivation_et_qr_d_un_abonnement(): void
    {
        Http::fake([
            '*/titres-transport/PASS-2026-0EA4BEA1/suspendre' => Http::response(['statut' => 'SUSPENDU'] + self::TITRE),
            '*/titres-transport/PASS-2026-0EA4BEA1/reactiver' => Http::response(self::TITRE),
            '*/titres-transport/PASS-2026-0EA4BEA1/qr' => Http::response(['codeTitre' => 'PASS-2026-0EA4BEA1', 'qrCode' => 'MT1|A|…', 'expireLe' => '2030-01-17T10:20:00']),
        ]);

        $this->post(route('admin.billetterie.titres.suspendre', 'PASS-2026-0EA4BEA1'))->assertSessionHas('success');
        $this->post(route('admin.billetterie.titres.reactiver', 'PASS-2026-0EA4BEA1'))->assertSessionHas('success');
        $this->getJson(route('admin.billetterie.titres.qr', 'PASS-2026-0EA4BEA1'))->assertOk()->assertJsonPath('qrCode', 'MT1|A|…');
    }

    public function test_code_d_abonnement_invalide_rejete_sans_appel(): void
    {
        Http::fake();
        $this->post('/admin/billetterie/titres-transport/'.rawurlencode('../admin').'/suspendre')->assertNotFound();
        Http::assertNothingSent();
    }

    public function test_offres_creation_et_activation(): void
    {
        Http::fake([
            '*/configurations-abonnement' => fn (Request $r) => $r->method() === 'GET'
                ? Http::response([self::OFFRE, ['id' => 3, 'actif' => false, 'libelle' => 'Pass hebdo'] + self::OFFRE])
                : Http::response(['id' => 4, 'libelle' => 'Pass annuel'] + self::OFFRE, 201),
            '*/configurations-abonnement/3' => Http::response(self::OFFRE),
        ]);

        $this->get(route('admin.billetterie.offres.index'))->assertOk()->assertSeeInOrder(['Pass mensuel', 'Pass hebdo'])->assertSee('Activer');

        $this->post(route('admin.billetterie.offres.store'), ['libelle' => 'Pass annuel', 'prix' => '50000', 'dureeJours' => '365', 'actif' => '0'])
            ->assertSessionHas('success');
        $this->put(route('admin.billetterie.offres.update', 3), ['libelle' => 'Pass hebdo', 'prix' => 1500, 'dureeJours' => 7, 'actif' => '1'])
            ->assertSessionHas('success');

        Http::assertSent(fn (Request $r) => $r->method() === 'POST' && $r->data() === ['libelle' => 'Pass annuel', 'prix' => 50000.0, 'dureeJours' => 365, 'actif' => false]);
        Http::assertSent(fn (Request $r) => $r->method() === 'PUT' && $r['actif'] === true);
    }

    public function test_offre_prix_nul_refuse(): void
    {
        $this->post(route('admin.billetterie.offres.store'), ['libelle' => 'X', 'prix' => 0, 'dureeJours' => 30])->assertSessionHasErrors('prix');
    }

    // ------------------------------------------------------------------ Passagers & comptes

    public function test_liste_et_fiche_passager(): void
    {
        Http::fake([
            '*/auth/passagers?*' => Http::response($this->page([self::PASSAGER])),
            '*/auth/passagers/60' => Http::response(self::PASSAGER),
            '*/titres-transport/passager/60' => Http::response([self::TITRE]),
            '*/billets/passager/60' => Http::response([['passagerId' => 60] + self::BILLET]),
            '*/configurations-abonnement/active' => Http::response(self::OFFRE),
        ]);

        $this->get(route('admin.passagers.index'))->assertOk()->assertSee('Awa Traoré', false)->assertSee('Suspendre');
        $this->get(route('admin.passagers.show', 60))->assertOk()
            ->assertSee('PASS-2026-0EA4BEA1')->assertSee('MLT-2026-9A07B5C2')->assertSee('Renouveler · Pass mensuel');
    }

    public function test_creation_d_un_passager_en_agence(): void
    {
        Http::fake(['*/auth/passagers/inscription' => Http::response(['id' => 61] + self::PASSAGER, 201)]);

        $this->post(route('admin.passagers.store'), [
            '_form' => 'creation', 'nom' => 'Traoré', 'prenom' => 'Awa', 'email' => 'awa@test.ml', 'telephone' => '+223', 'motDePasse' => 'Secret1', 'adresse' => '',
        ])->assertRedirect(route('admin.passagers.show', 61));

        Http::assertSent(fn (Request $r) => $r['adresse'] === null && ! isset($r['_form']) && $r['motDePasse'] === 'Secret1');
    }

    public function test_suspension_d_un_compte_et_protection_de_son_propre_compte(): void
    {
        Http::fake(['*/admin/utilisateurs/60/suspendre' => Http::response(['id' => 60, 'nomComplet' => 'Awa Traoré', 'statut' => 'SUSPENDU'])]);

        $this->post(route('admin.utilisateurs.suspendre', 60))->assertSessionHas('success', 'Compte suspendu : connexion et sessions en cours refusées. (Awa Traoré)');

        $this->post(route('admin.utilisateurs.suspendre', 1))->assertSessionHasErrors('api');
        Http::assertSentCount(1);
    }

    public function test_les_employes_affichent_leur_vrai_statut(): void
    {
        Http::fake(['*/admin/employes/chauffeurs' => Http::response([[
            'id' => 9, 'nom' => 'K', 'prenom' => 'M', 'email' => 'm@m.ml', 'telephone' => '1', 'matricule' => 'CHF-001',
            'numeroPermis' => 'P', 'categoriePermis' => 'D', 'dateExpirationPermis' => '2032-01-01', 'statut' => 'SUSPENDU',
        ]])]);

        $this->get(route('admin.chauffeurs.index'))->assertOk()->assertSee('Suspendu')->assertSee('Réactiver');
    }
}
