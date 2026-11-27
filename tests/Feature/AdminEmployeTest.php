<?php

namespace Tests\Feature;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdminEmployeTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withSession(['admin_token' => 'token-de-test', 'admin_user' => ['nomComplet' => 'Admin Test']]);
    }

    public static function types(): array
    {
        return [['chauffeurs'], ['caissiers'], ['mecaniciens'], ['responsables-flotte'], ['agents-exploitation'], ['controleurs']];
    }

    #[DataProvider('types')]
    public function test_les_pages_liste_et_creation_s_affichent(string $type): void
    {
        Http::fake(["*/admin/employes/{$type}" => Http::response([[
            'id' => 1, 'nom' => 'Diarra', 'prenom' => 'Awa', 'email' => 'a@m.ml', 'telephone' => '+223', 'matricule' => 'X-001',
            'numeroPermis' => 'P', 'categoriePermis' => 'D', 'dateExpirationPermis' => '2032-01-01', 'salaire' => 1.0,
            'caisseId' => 'CAISSE-004', 'zone' => 'Z', 'specialite' => 'Moteur', 'grade' => 'G', 'photo' => null, 'statut' => 'ACTIF',
        ]])]);

        $this->get(route("admin.{$type}.index"))->assertOk()->assertSee('Diarra');
        $this->get(route("admin.{$type}.create"))->assertOk()->assertSee('name="motDePasse"', false);
    }

    public function test_creation_chauffeur_genere_le_matricule_et_filtre_les_champs(): void
    {
        Http::fake([
            '*/admin/employes/chauffeurs' => fn (Request $r) => $r->method() === 'GET'
                ? Http::response([['matricule' => 'CHF-004'], ['matricule' => 'CHF-011']])
                : Http::response(['id' => 9], 201),
        ]);

        $this->post(route('admin.chauffeurs.store'), [
            '_token' => 'x', 'nom' => 'Diarra', 'prenom' => 'Awa', 'email' => 'awa@malitrans.ml', 'telephone' => '+22376000000',
            'motDePasse' => 'Secret123!', 'matricule' => '', 'salaire' => '150000', 'numeroPermis' => 'PERM-001',
            'categoriePermis' => 'D', 'dateExpirationPermis' => '2032-01-01', 'champInconnu' => 'x',
        ])->assertRedirect(route('admin.chauffeurs.index'))->assertSessionHas('success');

        Http::assertSent(fn (Request $r) => $r->method() === 'POST'
            && $r['matricule'] === 'CHF-012'
            && $r['salaire'] === 150000.0
            && ! isset($r['_token'], $r['champInconnu']));
    }

    public function test_creation_caissier_genere_la_caisse(): void
    {
        Http::fake(['*/admin/employes/caissiers' => fn (Request $r) => $r->method() === 'GET'
            ? Http::response([['matricule' => 'CAI-002', 'caisseId' => 'CAISSE-002']])
            : Http::response(['id' => 3], 201)]);

        $this->post(route('admin.caissiers.store'), [
            'nom' => 'S', 'prenom' => 'F', 'email' => 'f@m.ml', 'telephone' => '1', 'motDePasse' => 'Secret1',
            'salaire' => 100000, 'zone' => 'Gare',
        ])->assertRedirect(route('admin.caissiers.index'));

        Http::assertSent(fn (Request $r) => $r->method() === 'POST' && $r['matricule'] === 'CAI-003' && $r['caisseId'] === 'CAISSE-003');
    }

    public function test_modification_sans_mot_de_passe_ne_l_envoie_pas(): void
    {
        Http::fake(['*/admin/employes/controleurs/5' => Http::response(['id' => 5])]);

        $this->put(route('admin.controleurs.update', 5), [
            'nom' => 'K', 'prenom' => 'S', 'email' => 's@m.ml', 'telephone' => '1', 'zone' => 'Z', 'motDePasse' => '',
        ])->assertRedirect(route('admin.controleurs.index'));

        Http::assertSent(fn (Request $r) => $r->method() === 'PUT' && ! array_key_exists('motDePasse', $r->data()) && ! isset($r['salaire']));
    }

    public function test_erreurs_de_validation_de_l_api_par_champ(): void
    {
        Http::fake(['*/admin/employes/mecaniciens/2' => Http::response([
            'status' => 400, 'message' => 'Certains champs sont invalides',
            'validationErrors' => ['motDePasse' => 'Le mot de passe est obligatoire'],
        ], 400)]);

        $this->from(route('admin.mecaniciens.index'))->put(route('admin.mecaniciens.update', 2), [
            'nom' => 'K', 'prenom' => 'S', 'email' => 's@m.ml', 'telephone' => '1', 'salaire' => 1, 'specialite' => 'M',
        ])->assertRedirect(route('admin.mecaniciens.index'))
            ->assertSessionHasErrors(['motDePasse' => 'Le mot de passe est obligatoire']);
    }

    public function test_echec_de_suppression_affiche_le_message(): void
    {
        Http::fake(['*' => Http::response(['message' => 'Employé introuvable'], 404)]);

        $this->from(route('admin.chauffeurs.index'))->delete(route('admin.chauffeurs.destroy', 99))
            ->assertSessionHasErrors(['api' => 'Employé introuvable']);
    }

    public function test_type_inconnu_introuvable(): void
    {
        $this->get('/admin/employes/pilotes')->assertNotFound();
    }
}
