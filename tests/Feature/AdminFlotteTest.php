<?php

namespace Tests\Feature;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AdminFlotteTest extends TestCase
{
    private const VEHICULES = [
        ['id' => 25, 'numeroBus' => 'B-07', 'immatriculation' => 'BKO-1212-ML', 'marque' => 'Tata', 'modele' => 'LP 909', 'annee' => 2024,
            'capaciteAssise' => 32, 'capaciteDebout' => 28, 'kilometrage' => null, 'carburant' => null, 'etat' => 'EN_SERVICE', 'gpsActif' => true, 'depot' => null],
        ['id' => 26, 'numeroBus' => 'BUS-87', 'immatriculation' => 'AA-87-ML', 'marque' => null, 'modele' => null, 'annee' => null,
            'capaciteAssise' => 30, 'capaciteDebout' => 20, 'kilometrage' => null, 'carburant' => null, 'etat' => 'EN_PANNE', 'gpsActif' => false, 'depot' => null],
    ];

    private const TRAJET = [
        'id' => 14, 'date' => '2030-01-15', 'heureDebut' => '08:00:00', 'heureFin' => '09:00:00', 'statut' => 'PLANIFIE', 'interrompuLe' => null,
        'chauffeurId' => 45, 'nomCompletChauffeur' => 'Moussa Keita', 'vehiculeId' => 26, 'numeroBusVehicule' => 'BUS-87',
        'immatriculationVehicule' => 'AA-87-ML', 'ligneId' => 15, 'numeroLigne' => 'L-112', 'nomLigne' => 'Ligne 112',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->withSession(['admin_token' => 'token-de-test', 'admin_user' => ['nomComplet' => 'Admin Test']]);
    }

    private function fakeReferentiels(array $autres = []): void
    {
        Http::fake($autres + [
            '*/admin/vehicules' => Http::response(self::VEHICULES),
            '*/admin/employes/chauffeurs' => Http::response([['id' => 45, 'nom' => 'Keita', 'prenom' => 'Moussa', 'matricule' => 'CHF-001']]),
            '*/admin/lignes' => Http::response([['id' => 15, 'numero' => 'L-112', 'nom' => 'Ligne 112', 'tarif' => 300.0]]),
        ]);
    }

    // ------------------------------------------------------------------ Véhicules

    public function test_liste_des_vehicules_avec_etats(): void
    {
        $this->fakeReferentiels();

        $this->get(route('admin.vehicules.index'))->assertOk()
            ->assertSee('BKO-1212-ML')->assertSee('En panne')->assertSee('60 places');
    }

    public function test_creation_propose_et_genere_le_numero_de_bus(): void
    {
        Http::fake(['*/admin/vehicules' => fn (Request $r) => $r->method() === 'GET'
            ? Http::response(self::VEHICULES)
            : Http::response(['id' => 30], 201)]);

        $this->get(route('admin.vehicules.create'))->assertOk()->assertSee('value="B-08"', false);

        $this->post(route('admin.vehicules.store'), [
            'numeroBus' => '', 'immatriculation' => 'bko-3030-ml', 'capaciteAssise' => '0', 'capaciteDebout' => '40',
            'etat' => 'AU_DEPOT', 'gpsActif' => '0',
        ])->assertRedirect(route('admin.vehicules.index'));

        Http::assertSent(fn (Request $r) => $r->method() === 'POST' && $r['numeroBus'] === 'B-08'
            && $r['immatriculation'] === 'BKO-3030-ML' && $r['capaciteAssise'] === 0 && $r['gpsActif'] === false && $r['annee'] === null);
    }

    public function test_etat_inconnu_refuse(): void
    {
        Http::fake();

        $this->post(route('admin.vehicules.store'), ['immatriculation' => 'X', 'capaciteAssise' => 1, 'capaciteDebout' => 1, 'etat' => 'DISPONIBLE'])
            ->assertSessionHasErrors('etat');
        Http::assertNothingSent();
    }

    public function test_changement_d_etat_rapide(): void
    {
        Http::fake(['*/admin/vehicules/25/etat' => Http::response(self::VEHICULES[0])]);

        $this->from(route('admin.vehicules.index'))->patch(route('admin.vehicules.etat', 25), ['etat' => 'EN_MAINTENANCE'])
            ->assertRedirect(route('admin.vehicules.index'))
            ->assertSessionHas('success', 'État du véhicule : En maintenance.');

        Http::assertSent(fn (Request $r) => $r->method() === 'PATCH' && $r->data() === ['etat' => 'EN_MAINTENANCE']);
    }

    // ------------------------------------------------------------------ Trajets

    public function test_liste_paginee_et_filtree_des_trajets(): void
    {
        $this->fakeReferentiels([
            '*/admin/affectations/a-reaffecter' => Http::response([self::TRAJET]),
            '*/admin/affectations?*' => Http::response(['contenu' => [self::TRAJET], 'page' => 1, 'taille' => 20, 'totalElements' => 21, 'totalPages' => 2]),
        ]);

        $this->get(route('admin.affectations.index', ['date' => '2030-01-15', 'ligneId' => 15, 'page' => 2]))
            ->assertOk()
            ->assertSee('Moussa Keita')->assertSee('Planifié')->assertSee('21–21 sur 21')->assertSee('2 / 2');

        Http::assertSent(fn (Request $r) => str_contains($r->url(), '/admin/affectations?')
            && $r['date'] === '2030-01-15' && $r['ligneId'] == 15 && $r['page'] == 1 && $r['taille'] == 20);
    }

    public function test_formulaire_de_creation_desactive_les_bus_indisponibles(): void
    {
        $this->fakeReferentiels();

        $this->get(route('admin.affectations.create'))->assertOk()
            ->assertSee('value="26"  disabled', false)
            ->assertSee('Moussa Keita');
    }

    public function test_planification_envoie_les_heures_au_format_api(): void
    {
        Http::fake(['*/admin/affectations' => Http::response(self::TRAJET, 201)]);

        $this->post(route('admin.affectations.store'), [
            'date' => '2030-01-15', 'heureDebut' => '08:00', 'heureFin' => '09:00:00', 'chauffeurId' => '45', 'vehiculeId' => '25', 'ligneId' => '15',
            'statut' => 'PLANIFIEE',
        ])->assertRedirect(route('admin.affectations.index', ['date' => '2030-01-15']));

        Http::assertSent(fn (Request $r) => $r->data() === [
            'date' => '2030-01-15', 'heureDebut' => '08:00', 'heureFin' => '09:00', 'chauffeurId' => 45, 'vehiculeId' => 25, 'ligneId' => 15,
        ]);
    }

    public function test_heure_de_fin_avant_le_debut_refusee(): void
    {
        Http::fake();

        $this->post(route('admin.affectations.store'), [
            'date' => '2030-01-15', 'heureDebut' => '10:00', 'heureFin' => '09:00', 'chauffeurId' => 1, 'vehiculeId' => 1, 'ligneId' => 1,
        ])->assertSessionHasErrors('heureFin');
        Http::assertNothingSent();
    }

    public function test_cycle_de_vie_du_trajet(): void
    {
        Http::fake(['*/trajets/14/*' => Http::response(self::TRAJET)]);

        $this->post(route('admin.affectations.demarrer', 14))->assertSessionHas('success', 'Trajet démarré.');
        $this->post(route('admin.affectations.terminer', 14))->assertSessionHas('success', 'Trajet terminé.');
        $this->post(route('admin.affectations.interrompre', 14), ['description' => ' Panne moteur '])->assertSessionHas('success');

        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/trajets/14/demarrer'));
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/trajets/14/interrompre') && $r['description'] === 'Panne moteur');
    }

    public function test_interruption_sans_description_refusee(): void
    {
        $this->post(route('admin.affectations.interrompre', 14), ['description' => ''])->assertSessionHasErrors('description');
    }

    public function test_demarrage_trop_tot_affiche_le_message_de_l_api(): void
    {
        Http::fake(['*' => Http::response(['message' => 'Ce trajet ne peut pas encore démarrer (départ à 10:00).'], 400)]);

        $this->post(route('admin.affectations.demarrer', 14))
            ->assertSessionHasErrors(['api' => 'Ce trajet ne peut pas encore démarrer (départ à 10:00).']);
    }

    public function test_page_a_reaffecter(): void
    {
        $this->fakeReferentiels(['*/admin/affectations/a-reaffecter' => Http::response([self::TRAJET])]);

        $this->get(route('admin.affectations.a-reaffecter'))->assertOk()
            ->assertSee('BUS-87')->assertSee('Réaffecter')->assertSee('Choisir un véhicule disponible');
    }
}
