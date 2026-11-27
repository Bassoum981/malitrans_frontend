<?php

namespace Tests\Feature;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AdminAppareilTest extends TestCase
{
    private const APPAREILS = [
        ['id' => 1, 'code' => 'P01', 'libelle' => 'POS bus 12', 'clePublique' => 'MCowBQYDK2VwAyEA3279hHPsYAD0uHqlCQjw71ow6jUvIJcP6fvNjjIvcvY=',
            'actif' => true, 'enroleLe' => '2030-01-10T08:00:00', 'revoqueLe' => null, 'dernierCompteur' => 41],
        ['id' => 2, 'code' => 'P07', 'libelle' => null, 'clePublique' => 'MCowBQYDK2VwAyEAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA=',
            'actif' => false, 'enroleLe' => '2030-01-01T08:00:00', 'revoqueLe' => '2030-01-12T09:00:00', 'dernierCompteur' => 3],
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->withSession(['admin_token' => 'token-de-test', 'admin_user' => ['id' => 1, 'nomComplet' => 'Admin Test']]);
    }

    /** Clé publique Ed25519 au format X.509 attendu par l'API (en-tête fixe + 32 octets). */
    private function cle(): string
    {
        return base64_encode("\x30\x2A\x30\x05\x06\x03\x2B\x65\x70\x03\x21\x00".random_bytes(32));
    }

    public function test_liste_et_code_propose(): void
    {
        Http::fake(['*/admin/appareils' => Http::response(self::APPAREILS)]);

        $this->get(route('admin.appareils.index'))->assertOk()
            ->assertSee('POS bus 12')->assertSee('Révoqué')->assertSee('value="P08"', false);
    }

    public function test_enrolement_avec_code_genere(): void
    {
        $cle = $this->cle();
        Http::fake(['*/admin/appareils' => fn (Request $r) => $r->method() === 'GET'
            ? Http::response(self::APPAREILS)
            : Http::response(['id' => 3, 'code' => 'P08'], 201)]);

        $this->post(route('admin.appareils.store'), ['code' => '', 'libelle' => ' POS bus 3 ', 'clePublique' => chunk_split($cle, 20, "\n")])
            ->assertSessionHas('success', 'Appareil P08 enrôlé : il peut charger ses données et vendre hors ligne.');

        Http::assertSent(fn (Request $r) => $r->method() === 'POST' && $r->data() === ['code' => 'P08', 'libelle' => 'POS bus 3', 'clePublique' => $cle]);
    }

    public function test_code_saisi_mis_en_majuscules(): void
    {
        Http::fake(['*/admin/appareils' => Http::response(['id' => 3, 'code' => 'BUS12'], 201)]);

        $this->post(route('admin.appareils.store'), ['code' => 'bus12', 'clePublique' => $this->cle()])->assertSessionHas('success');
        Http::assertSent(fn (Request $r) => $r['code'] === 'BUS12');
    }

    public function test_cle_publique_invalide_refusee_sans_appel(): void
    {
        Http::fake();

        foreach (['pas-du-base64', base64_encode(random_bytes(44)), base64_encode("\x30\x2A\x30\x05\x06\x03\x2B\x65\x70\x03\x21\x00".random_bytes(16))] as $cle) {
            $this->post(route('admin.appareils.store'), ['code' => 'P09', 'clePublique' => $cle])->assertSessionHasErrors('clePublique');
        }
        $this->post(route('admin.appareils.store'), ['code' => 'P-9', 'clePublique' => $this->cle()])->assertSessionHasErrors('code');

        Http::assertNothingSent();
    }

    public function test_code_deja_utilise_affiche_le_message_de_l_api(): void
    {
        Http::fake(['*' => Http::response(['message' => 'Un appareil porte déjà le code P01.'], 400)]);

        $this->post(route('admin.appareils.store'), ['code' => 'P01', 'clePublique' => $this->cle()])
            ->assertSessionHasErrors(['api' => 'Un appareil porte déjà le code P01.']);
    }

    public function test_revocation(): void
    {
        Http::fake(['*/admin/appareils/1/revoquer' => Http::response(['actif' => false] + self::APPAREILS[0])]);

        $this->post(route('admin.appareils.revoquer', 1))
            ->assertSessionHas('success', 'Appareil P01 révoqué : ses ventes postérieures seront rejetées.');
    }
}
