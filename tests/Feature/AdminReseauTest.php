<?php

namespace Tests\Feature;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AdminReseauTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withSession(['admin_token' => 'token-de-test', 'admin_user' => ['nomComplet' => 'Admin Test']]);
    }

    private const LIGNES = [
        ['id' => 1, 'numero' => 'L-3', 'nom' => 'Ligne 3', 'couleur' => null, 'distance' => null, 'tarif' => 300.0, 'nombreArrets' => 2],
        ['id' => 20, 'numero' => 'L-09', 'nom' => 'Kalaban - Centre', 'couleur' => '#1F6FEB', 'distance' => 12.5, 'tarif' => 250.0, 'nombreArrets' => 0],
    ];

    public function test_liste_et_creation_proposent_le_numero_suivant(): void
    {
        Http::fake(['*/admin/lignes' => Http::response(self::LIGNES)]);

        $this->get(route('admin.lignes.index'))->assertOk()->assertSee('Kalaban - Centre')->assertSee(route('admin.lignes.show', 20));
        $this->get(route('admin.lignes.create'))->assertOk()->assertSee('value="L-10"', false);
    }

    public function test_creation_sans_numero_le_genere_et_redirige_vers_les_arrets(): void
    {
        Http::fake(['*/admin/lignes' => fn (Request $r) => $r->method() === 'GET'
            ? Http::response(self::LIGNES)
            : Http::response(['id' => 21, 'numero' => 'L-10'], 200)]);

        $this->post(route('admin.lignes.store'), ['numero' => '', 'nom' => 'Sogoniko - ACI', 'couleur' => '#AA00CC', 'tarif' => '0'])
            ->assertRedirect(route('admin.lignes.show', 21));

        Http::assertSent(fn (Request $r) => $r->method() === 'POST' && $r['numero'] === 'L-10'
            && $r['tarif'] === 0.0 && $r['distance'] === null && $r['couleur'] === '#AA00CC');
    }

    public function test_couleur_invalide_refusee(): void
    {
        Http::fake();

        $this->post(route('admin.lignes.store'), ['nom' => 'X', 'couleur' => 'rouge'])->assertSessionHasErrors('couleur');
        Http::assertNothingSent();
    }

    public function test_detail_ligne_trie_les_arrets_et_propose_l_ordre_suivant(): void
    {
        Http::fake(['*/lignes/1' => Http::response(self::LIGNES[0] + ['arrets' => [
            ['id' => 1, 'ligneId' => 1, 'nom' => 'Terminus Sud', 'quartier' => 'Badalabougou', 'commune' => 'Commune V', 'latitude' => 12.62, 'longitude' => -7.99, 'ordre' => 3],
            ['id' => 2, 'ligneId' => 1, 'nom' => 'Marché', 'quartier' => null, 'commune' => null, 'latitude' => null, 'longitude' => null, 'ordre' => 1],
        ]])]);

        $this->get(route('admin.lignes.show', 1))
            ->assertOk()
            ->assertSeeInOrder(['Marché', 'Terminus Sud'])
            ->assertSee('value="4"', false);
    }

    public function test_detail_ligne_introuvable(): void
    {
        Http::fake(['*' => Http::response(['message' => 'Ligne introuvable avec l\'id : 9'], 404)]);

        $this->get(route('admin.lignes.show', 9))
            ->assertRedirect(route('admin.lignes.index'))
            ->assertSessionHasErrors(['api' => 'Ligne introuvable avec l\'id : 9']);
    }

    public function test_crud_des_arrets(): void
    {
        Http::fake([
            '*/admin/lignes/1/arrets' => Http::response(['id' => 7], 201),
            '*/admin/arrets/7' => Http::response(['id' => 7]),
        ]);

        $this->post(route('admin.lignes.arrets.store', 1), ['nom' => 'Marché', 'ordre' => '2', 'latitude' => '12.62', 'longitude' => ''])
            ->assertRedirect(route('admin.lignes.show', 1));
        $this->put(route('admin.lignes.arrets.update', [1, 7]), ['nom' => 'Grand Marché', 'ordre' => 2])
            ->assertRedirect(route('admin.lignes.show', 1));
        $this->delete(route('admin.lignes.arrets.destroy', [1, 7]))
            ->assertRedirect(route('admin.lignes.show', 1));

        Http::assertSent(fn (Request $r) => $r->method() === 'POST' && $r['ordre'] === 2 && $r['latitude'] === 12.62 && $r['longitude'] === null);
        Http::assertSent(fn (Request $r) => $r->method() === 'PUT' && str_ends_with($r->url(), '/admin/arrets/7') && $r['nom'] === 'Grand Marché');
        Http::assertSent(fn (Request $r) => $r->method() === 'DELETE' && str_ends_with($r->url(), '/admin/arrets/7'));
    }

    public function test_coordonnees_hors_limites_refusees(): void
    {
        $this->post(route('admin.lignes.arrets.store', 1), ['nom' => 'X', 'ordre' => 1, 'latitude' => 95])
            ->assertSessionHasErrors('latitude');
    }

    public function test_suppression_refusee_par_l_api(): void
    {
        Http::fake(['*' => Http::response(['message' => 'Impossible de supprimer cette ligne : des trajets y sont rattachés.'], 400)]);

        $this->from(route('admin.lignes.index'))->delete(route('admin.lignes.destroy', 1))
            ->assertRedirect(route('admin.lignes.index'))
            ->assertSessionHasErrors(['api' => 'Impossible de supprimer cette ligne : des trajets y sont rattachés.']);
    }
}
