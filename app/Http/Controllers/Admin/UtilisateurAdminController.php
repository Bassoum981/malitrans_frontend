<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\MaliTransApiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Session;

/**
 * Suspension / réactivation de n'importe quel compte (employé ou passager) : /api/admin/utilisateurs/{id}/… (API.md §5.1).
 * Effet immédiat côté API : connexion refusée et tokens en cours rejetés.
 */
class UtilisateurAdminController extends Controller
{
    public function __construct(private readonly MaliTransApiService $api) {}

    public function suspendre(string $id): RedirectResponse
    {
        if ((string) (Session::get('admin_user.id')) === $id) {
            return back()->withErrors(['api' => 'Vous ne pouvez pas suspendre votre propre compte.']);
        }

        return $this->changer($id, 'suspendre', 'Compte suspendu : connexion et sessions en cours refusées.');
    }

    public function reactiver(string $id): RedirectResponse
    {
        return $this->changer($id, 'reactiver', 'Compte réactivé.');
    }

    private function changer(string $id, string $action, string $succes): RedirectResponse
    {
        $response = $this->api->post("/admin/utilisateurs/{$id}/{$action}");

        if ($response->failed()) {
            return back()->withErrors($this->api->erreurs($response, 'Opération impossible sur ce compte.'));
        }

        $compte = $response->json();

        return back()->with('success', $succes.(isset($compte['nomComplet']) ? " ({$compte['nomComplet']})" : ''));
    }
}
