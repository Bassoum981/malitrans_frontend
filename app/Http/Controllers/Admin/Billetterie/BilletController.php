<?php

namespace App\Http\Controllers\Admin\Billetterie;

use App\Http\Controllers\Controller;
use App\Services\MaliTransApiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Billets ponctuels : consultation par trajet et annulation (voir API.md §5.6).
 *
 * La vente est faite à bord par le receveur (POST /billets/acheter, rôle CTR) : elle n'existe pas au back-office.
 */
class BilletController extends Controller
{
    public function __construct(private readonly MaliTransApiService $api) {}

    public function index(Request $request): View
    {
        $filtres = $request->validate([
            'date' => 'nullable|date_format:Y-m-d',
            'affectationId' => 'nullable|integer',
        ]);
        $date = $filtres['date'] ?? now()->toDateString();

        // Trajets du jour choisi (100 = taille maximale d'une page de l'API).
        $trajets = $this->api->liste($this->api->get('/admin/affectations', ['date' => $date, 'taille' => 100]));
        $trajetId = (int) ($filtres['affectationId'] ?? 0) ?: null;
        $trajet = collect($trajets)->firstWhere('id', $trajetId);

        $billets = $trajetId ? $this->api->liste($this->api->get("/billets/trajet/{$trajetId}")) : [];
        $valides = collect($billets)->where('statut', 'VALIDE');

        return view('admin.billetterie.billets.index', [
            'date' => $date,
            'trajets' => $trajets,
            'trajet' => $trajet,
            'trajetId' => $trajetId,
            'billets' => $billets,
            'synthese' => [
                'valides' => $valides->count(),
                'montant' => $valides->sum('montantPaye'),
                'annules' => collect($billets)->where('statut', 'ANNULE')->count(),
                'horsLigne' => collect($billets)->where('horsLigne', true)->count(),
            ],
        ]);
    }

    public function annuler(Request $request, string $id): RedirectResponse
    {
        $donnees = $request->validate(['motif' => 'required|string|max:255']);
        $response = $this->api->post("/billets/{$id}/annuler", ['motif' => trim($donnees['motif'])]);

        if ($response->failed()) {
            return back()->withErrors($this->api->erreurs($response, 'Impossible d’annuler ce billet.'));
        }

        return back()->with('success', 'Billet '.($response->json('numeroBillet') ?? '').' annulé (contre-écriture enregistrée).');
    }
}
