<?php

namespace Tests\Feature;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AdminCaisseTest extends TestCase
{
    private const SERVICE = [
        'id' => 48, 'receveurId' => 241, 'receveurNomComplet' => 'Seydou Coulibaly',
        'ouvertLe' => '2030-01-15T06:00:00', 'clotureLe' => '2030-01-15T14:00:00', 'statut' => 'CLOTURE',
        'nombreVentes' => 2, 'montantEncaisse' => 600.0, 'montantRemis' => null, 'ecart' => null, 'commentaire' => null,
        'recuParNomComplet' => null, 'dateVersement' => null,
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->withSession(['admin_token' => 'token-de-test', 'admin_user' => ['id' => 1, 'nomComplet' => 'Admin Test']]);
    }

    public function test_par_defaut_les_services_a_verser(): void
    {
        Http::fake(['*/services-receveur?*' => Http::response([self::SERVICE])]);

        $this->get(route('admin.caisse.services.index'))->assertOk()
            ->assertSee('Seydou Coulibaly')->assertSee('600 FCFA')->assertSee('Recevoir');

        Http::assertSent(fn (Request $r) => $r['statut'] === 'CLOTURE');
    }

    public function test_services_verses_avec_ecarts(): void
    {
        Http::fake(['*/services-receveur?*' => Http::response([
            ['statut' => 'VERSE', 'montantRemis' => 500.0, 'ecart' => -100.0, 'commentaire' => 'Monnaie manquante', 'dateVersement' => '2030-01-15T14:10:00'] + self::SERVICE,
        ])]);

        $this->get(route('admin.caisse.services.index', ['statut' => 'VERSE']))->assertOk()
            ->assertSee('-100 FCFA')->assertSee('Monnaie manquante');
    }

    public function test_statut_inconnu_refuse(): void
    {
        Http::fake();
        $this->get(route('admin.caisse.services.index', ['statut' => 'PERDU']))->assertSessionHasErrors('statut');
        Http::assertNothingSent();
    }

    public function test_versement_sans_ecart(): void
    {
        Http::fake(['*/services-receveur/48/versement' => Http::response(['statut' => 'VERSE', 'montantRemis' => 600.0, 'ecart' => 0.0] + self::SERVICE)]);

        $this->post(route('admin.caisse.services.versement', 48), ['montantRemis' => '600', 'commentaire' => ''])
            ->assertRedirect(route('admin.caisse.services.index', ['statut' => 'CLOTURE']))
            ->assertSessionHas('success', 'Versement de 600 FCFA enregistré pour Seydou Coulibaly, sans écart.');

        Http::assertSent(fn (Request $r) => $r->data() === ['montantRemis' => 600.0, 'commentaire' => null]);
    }

    public function test_ecart_sans_commentaire_affiche_le_refus_de_l_api(): void
    {
        Http::fake(['*' => Http::response(['message' => 'Écart de -100.0 FCFA : un commentaire justificatif est obligatoire.'], 400)]);

        $this->post(route('admin.caisse.services.versement', 48), ['montantRemis' => '500'])
            ->assertSessionHasErrors(['api' => 'Écart de -100.0 FCFA : un commentaire justificatif est obligatoire.']);
    }

    public function test_montant_negatif_refuse(): void
    {
        $this->post(route('admin.caisse.services.versement', 48), ['montantRemis' => '-5'])->assertSessionHasErrors('montantRemis');
    }

    public function test_cloture_et_fiche_du_service(): void
    {
        Http::fake([
            '*/services-receveur/48/cloturer' => Http::response(self::SERVICE),
            '*/services-receveur/48' => Http::response(['statut' => 'VERSE', 'montantRemis' => 600.0, 'ecart' => 0.0, 'recuParNomComplet' => 'Fatou Sangaré'] + self::SERVICE),
        ]);

        $this->post(route('admin.caisse.services.cloturer', 48))->assertRedirect(route('admin.caisse.services.index', ['statut' => 'CLOTURE']));
        $this->get(route('admin.caisse.services.show', 48))->assertOk()->assertSee('Fatou Sangaré')->assertSee('Sans écart');
    }
}
