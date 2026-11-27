<?php

namespace Tests\Feature;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AdminPilotageTest extends TestCase
{
    /** Réponse réelle documentée dans API.md §5.10. */
    private const TABLEAU_DE_BORD = [
        'date' => '2030-01-15', 'genereLe' => '2030-01-15T10:20:00',
        'recettes' => ['totalEncaisse' => 6500.0, 'nombreBillets' => 5, 'montantBillets' => 1500.0, 'nombreAbonnements' => 1,
            'montantAbonnements' => 5000.0, 'nombreBilletsAnnules' => 1, 'montantBilletsAnnules' => 300.0, 'variationVeillePourcent' => null],
        'exploitation' => ['nombreTrajets' => 3, 'trajetsParStatut' => ['PLANIFIE' => 2, 'EN_COURS' => 0, 'TERMINE' => 0, 'INTERROMPU' => 1],
            'trajetsInterrompus' => [['id' => 84, 'ligneNumero' => 'L-621', 'heureDebut' => '10:15:00', 'heureFin' => '11:15:00',
                'immatriculation' => 'AA-625-ML', 'statut' => 'INTERROMPU', 'capacite' => 50, 'montees' => 1, 'tauxMontees' => 2.0, 'surcharge' => false]]],
        'frequentation' => ['totalMontees' => 6, 'billets' => 5, 'monteesAbonnes' => 1, 'transferts' => 0, 'abonnesDistincts' => 1,
            'parLigne' => [['ligneNumero' => 'L-621', 'ligneNom' => 'Ligne 621', 'billets' => 5, 'monteesAbonnes' => 1, 'transferts' => 0, 'total' => 6]]],
        'remplissage' => ['tauxMoyen' => 5.9, 'trajetsEnSurcharge' => 1,
            'parLigne' => [['ligneNumero' => 'L-621', 'ligneNom' => 'Ligne 621', 'trajets' => 3, 'capacite' => 102, 'montees' => 6, 'taux' => 5.9]],
            'trajetsLesPlusCharges' => []],
        'caisse' => ['servicesOuverts' => 1, 'servicesAVerser' => 1, 'montantAVerser' => 300.0, 'versementsDuJour' => 1,
            'montantVerse' => 200.0, 'nombreEcarts' => 1, 'totalEcarts' => -100.0],
        'anomalies' => ['nonResolues' => 1, 'parType' => ['MONTANT_DIFFERENT' => 1]],
        'flotte' => ['EN_SERVICE' => 2, 'EN_PANNE' => 1, 'EN_MAINTENANCE' => 0, 'AU_DEPOT' => 0],
        'tendance7Jours' => [
            ['date' => '2030-01-14', 'totalEncaisse' => 3000.0, 'nombreBillets' => 10, 'montees' => 12],
            ['date' => '2030-01-15', 'totalEncaisse' => 6500.0, 'nombreBillets' => 5, 'montees' => 6],
        ],
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->withSession(['admin_token' => 'token-de-test', 'admin_user' => ['id' => 1, 'nomComplet' => 'Admin Test']]);
    }

    public function test_tableau_de_bord_complet(): void
    {
        Http::fake(['*/rapports/tableau-de-bord?*' => Http::response(self::TABLEAU_DE_BORD)]);

        $this->get(route('admin.dashboard', ['date' => '2030-01-15']))->assertOk()
            ->assertSee('6 500 FCFA')->assertSee('AA-625-ML')->assertSee('-100 FCFA')
            ->assertSee('Ligne 621')->assertSee('5,9 %')->assertSee('Mardi 15 janvier 2030');

        Http::assertSent(fn (Request $r) => $r['date'] === '2030-01-15');
    }

    public function test_tableau_de_bord_indisponible(): void
    {
        Http::fake(['*' => Http::response(['message' => 'Erreur inattendue'], 500)]);

        $this->get(route('admin.dashboard'))->assertOk()->assertSee('Erreur inattendue');
    }

    public function test_recettes_du_jour(): void
    {
        Http::fake(['*/rapports/recettes?*' => Http::response([
            'date' => '2030-01-15', 'totalEncaisse' => 6500.0, 'nombreBillets' => 5, 'montantBillets' => 1500.0, 'nombreAbonnements' => 1,
            'montantAbonnements' => 5000.0, 'nombreBilletsAnnules' => 1, 'montantBilletsAnnules' => 300.0,
            'parAgent' => [['agentId' => 7, 'agentNomComplet' => 'Fatou Sangaré', 'nombreBillets' => 0, 'montantBillets' => 0.0,
                'nombreAbonnements' => 1, 'montantAbonnements' => 5000.0, 'total' => 5000.0]],
            'parLigne' => [['ligneNumero' => 'L-621', 'ligneNom' => 'Ligne 621', 'nombreBillets' => 5, 'montant' => 1500.0]],
        ])]);

        $this->get(route('admin.rapports.recettes', ['date' => '2030-01-15']))->assertOk()
            ->assertSee('Fatou Sangaré')->assertSee('5 000 FCFA')->assertSee('L-621');
    }

    public function test_ecarts_sur_periode_par_defaut(): void
    {
        Http::fake(['*/rapports/ecarts?*' => Http::response([[
            'serviceId' => 48, 'receveurId' => 241, 'receveurNomComplet' => 'Seydou Coulibaly', 'dateVersement' => '2030-01-15T14:10:00',
            'montantAttendu' => 600.0, 'montantRemis' => 500.0, 'ecart' => -100.0, 'commentaire' => 'Monnaie manquante', 'recuParNomComplet' => 'Fatou Sangaré',
        ]])]);

        $this->get(route('admin.rapports.ecarts'))->assertOk()->assertSee('Seydou Coulibaly')->assertSee('Monnaie manquante');

        Http::assertSent(fn (Request $r) => $r['au'] === now()->toDateString() && $r['du'] === now()->subDays(30)->toDateString());
    }

    public function test_periode_inversee_refusee(): void
    {
        Http::fake();
        $this->get(route('admin.rapports.ecarts', ['du' => '2030-02-01', 'au' => '2030-01-01']))->assertSessionHasErrors('au');
        Http::assertNothingSent();
    }

    public function test_anomalies_avec_libelles_et_resolues(): void
    {
        Http::fake(['*/rapports/anomalies?*' => Http::response([[
            'id' => 5, 'type' => 'MONTANT_DIFFERENT', 'description' => 'Montant 250 ≠ tarif 300', 'detecteeLe' => '2030-01-15T10:20:00',
            'agentId' => 241, 'agentNomComplet' => 'Seydou Coulibaly', 'appareilCode' => 'P01', 'affectationId' => 86,
            'numeroBillet' => 'MLT-P01-42', 'resolue' => false,
        ]])]);

        $this->get(route('admin.rapports.anomalies', ['du' => '2030-01-01', 'au' => '2030-01-31', 'inclureResolues' => 1]))->assertOk()
            ->assertSee('Montant différent')->assertSee('MLT-P01-42')->assertSee('Trajet #86');

        Http::assertSent(fn (Request $r) => $r['inclureResolues'] === 'true' && $r['du'] === '2030-01-01');
    }

    public function test_export_csv_relaye_tel_quel(): void
    {
        $csv = "\u{FEFF}date;type;reference\n2030-01-15T10:20;BILLET;MLT-2026-CD7431FC\n";
        Http::fake(['*/rapports/exports/ventes.csv?*' => Http::response($csv, 200, [
            'Content-Type' => 'text/csv;charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="malitrans-ventes-2030-01-01-2030-01-31.csv"',
        ])]);

        $reponse = $this->get(route('admin.rapports.exports.telecharger', ['type' => 'ventes', 'du' => '2030-01-01', 'au' => '2030-01-31']));

        $reponse->assertOk()
            ->assertHeader('Content-Disposition', 'attachment; filename="malitrans-ventes-2030-01-01-2030-01-31.csv"');
        $this->assertSame($csv, $reponse->getContent());
        Http::assertSent(fn (Request $r) => ! $r->hasHeader('Accept', 'application/json') && $r->hasHeader('Authorization', 'Bearer token-de-test'));
    }

    public function test_export_au_dela_de_92_jours_refuse(): void
    {
        Http::fake();
        $this->from(route('admin.rapports.exports'))
            ->get(route('admin.rapports.exports.telecharger', ['type' => 'versements', 'du' => '2030-01-01', 'au' => '2030-04-30']))
            ->assertRedirect(route('admin.rapports.exports'))
            ->assertSessionHasErrors(['au' => 'La période ne peut pas dépasser 92 jours.']);
        Http::assertNothingSent();
    }

    public function test_type_d_export_inconnu(): void
    {
        $this->get('/admin/rapports/exports/salaires.csv')->assertNotFound();
    }

    public function test_page_exports(): void
    {
        $this->get(route('admin.rapports.exports'))->assertOk()->assertSee('Montées validées');
    }
}
