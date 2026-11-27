<?php

namespace Tests\Feature;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AdminAuthTest extends TestCase
{
    private function jwt(int $exp): string
    {
        $encode = fn (array $d) => rtrim(strtr(base64_encode(json_encode($d)), '+/', '-_'), '=');

        return $encode(['alg' => 'HS256']).'.'.$encode(['sub' => 'admin@malitrans.ml', 'exp' => $exp]).'.signature';
    }

    public function test_la_page_de_connexion_s_affiche(): void
    {
        $this->get(route('admin.login'))->assertOk()->assertSee('Connexion');
    }

    public function test_un_admin_se_connecte(): void
    {
        Http::fake(['*/auth/connexion' => Http::response([
            'id' => 1, 'type' => 'Bearer', 'email' => 'admin@malitrans.ml', 'nomComplet' => 'Admin MaliTrans',
            'role' => 'ROLE_ADMIN', 'statut' => 'ACTIF', 'token' => $this->jwt(time() + 3600),
        ])]);

        $this->post(route('admin.login.submit'), ['email' => 'admin@malitrans.ml', 'password' => 'Admin123!'])
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHas('admin_token')
            ->assertSessionHas('admin_user.nomComplet', 'Admin MaliTrans');

        Http::assertSent(fn ($r) => $r['motDePasse'] === 'Admin123!' && $r['email'] === 'admin@malitrans.ml');
    }

    public function test_un_role_non_admin_est_refuse(): void
    {
        Http::fake(['*/auth/connexion' => Http::response([
            'email' => 'p@test.ml', 'role' => 'ROLE_PASSAGER', 'token' => $this->jwt(time() + 3600),
        ])]);

        $this->post(route('admin.login.submit'), ['email' => 'p@test.ml', 'password' => 'x'])
            ->assertSessionHasErrors('email')
            ->assertSessionMissing('admin_token');
    }

    public function test_identifiants_incorrects(): void
    {
        Http::fake(['*/auth/connexion' => Http::response(['message' => 'Identifiants invalides'], 401)]);

        $this->from(route('admin.login'))
            ->post(route('admin.login.submit'), ['email' => 'admin@malitrans.ml', 'password' => 'faux'])
            ->assertRedirect(route('admin.login'))
            ->assertSessionHasErrors(['email' => 'Email ou mot de passe incorrect.']);
    }

    public function test_compte_suspendu_affiche_le_message_de_l_api(): void
    {
        Http::fake(['*/auth/connexion' => Http::response(['message' => 'Votre compte est suspendu.'], 403)]);

        $this->post(route('admin.login.submit'), ['email' => 'admin@malitrans.ml', 'password' => 'x'])
            ->assertSessionHasErrors(['email' => 'Votre compte est suspendu.']);
    }

    public function test_token_expire_redirige_vers_la_connexion(): void
    {
        $this->withSession(['admin_token' => $this->jwt(time() - 10)])
            ->get(route('admin.lignes.index'))
            ->assertRedirect(route('admin.login'))
            ->assertSessionMissing('admin_token');
    }

    public function test_api_injoignable_affiche_une_page_d_erreur(): void
    {
        Http::fake(fn () => throw new ConnectionException('Connection refused'));

        $this->withSession(['admin_token' => $this->jwt(time() + 3600)])
            ->get(route('admin.lignes.index'))
            ->assertStatus(503)
            ->assertSee('Service indisponible');
    }

    public function test_les_listes_paginees_sont_lues(): void
    {
        Http::fake(['*/admin/affectations*' => Http::response([
            'contenu' => [['id' => 14, 'date' => '2030-01-15', 'heureDebut' => '08:00:00', 'heureFin' => '09:00:00', 'statut' => 'PLANIFIE',
                'chauffeurId' => 45, 'nomCompletChauffeur' => 'Moussa Keita', 'vehiculeId' => 19, 'numeroBusVehicule' => 'BUS-111',
                'immatriculationVehicule' => 'AA-111-ML', 'ligneId' => 15, 'numeroLigne' => 'L-112', 'nomLigne' => 'Ligne 112']],
            'page' => 0, 'taille' => 20, 'totalElements' => 1, 'totalPages' => 1,
        ]), '*' => Http::response([])]);

        $this->withSession(['admin_token' => $this->jwt(time() + 3600)])
            ->get(route('admin.affectations.index'))
            ->assertOk()
            ->assertSee('Moussa Keita');
    }
}
