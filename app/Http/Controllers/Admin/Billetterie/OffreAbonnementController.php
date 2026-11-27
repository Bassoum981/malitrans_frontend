<?php

namespace App\Http\Controllers\Admin\Billetterie;

use App\Http\Controllers\Controller;
use App\Services\MaliTransApiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Offres d'abonnement : /api/configurations-abonnement (voir API.md §5.7).
 * Une seule offre est active à la fois : en activer une désactive les autres (règle côté API).
 */
class OffreAbonnementController extends Controller
{
    public function __construct(private readonly MaliTransApiService $api) {}

    public function index(): View
    {
        $offres = collect($this->api->liste($this->api->get('/configurations-abonnement')))
            ->sortByDesc(fn (array $o) => [(int) ($o['actif'] ?? false), $o['id']])
            ->values()->all();

        return view('admin.billetterie.offres.index', compact('offres'));
    }

    public function store(Request $request): RedirectResponse
    {
        $response = $this->api->post('/configurations-abonnement', $this->payload($request));

        if ($response->failed()) {
            return back()->withErrors($this->api->erreurs($response, 'Erreur lors de la création de l’offre.'))->withInput();
        }

        return back()->with('success', 'Offre « '.$response->json('libelle').' » créée.');
    }

    public function update(Request $request, string $id): RedirectResponse
    {
        $response = $this->api->put("/configurations-abonnement/{$id}", $this->payload($request));

        if ($response->failed()) {
            return back()->withErrors($this->api->erreurs($response, 'Erreur lors de la mise à jour de l’offre.'))->withInput();
        }

        return back()->with('success', 'Offre mise à jour.');
    }

    private function payload(Request $request): array
    {
        $d = $request->validate([
            'libelle' => 'required|string|max:100',
            'prix' => 'required|numeric|gt:0',
            'dureeJours' => 'required|integer|min:1|max:3660',
            'actif' => 'nullable|boolean',
        ]);

        return [
            'libelle' => trim($d['libelle']),
            'prix' => (float) $d['prix'],
            'dureeJours' => (int) $d['dureeJours'],
            'actif' => $request->boolean('actif'),
        ];
    }
}
