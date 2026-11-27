<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\MaliTransApiService;
use App\Support\GenerateurIdentifiant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Réseau : lignes et arrêts (voir API.md §5.3).
 */
class LigneAdminController extends Controller
{
    /** Série des numéros de ligne générés : L-01, L-02… */
    private const PREFIXE_LIGNE = 'L';

    private const CHIFFRES_LIGNE = 2;

    public function __construct(private readonly MaliTransApiService $api) {}

    // ==========================================
    // LIGNES
    // ==========================================

    public function index(): View
    {
        $lignes = $this->api->liste($this->api->get('/admin/lignes'));

        return view('admin.exploitation.lignes.index', compact('lignes'));
    }

    public function create(): View
    {
        $numero = $this->numeroSuivant($this->api->liste($this->api->get('/admin/lignes')));

        return view('admin.exploitation.lignes.create', compact('numero'));
    }

    public function store(Request $request): RedirectResponse
    {
        $payload = $this->payloadLigne($request->validate($this->reglesLigne()));

        if (empty($payload['numero'])) {
            $payload['numero'] = $this->numeroSuivant($this->api->liste($this->api->get('/admin/lignes')));
        }

        $response = $this->api->post('/admin/lignes', $payload);

        if ($response->failed()) {
            return back()->withErrors($this->api->erreurs($response, 'Erreur lors de la création de la ligne.'))->withInput();
        }

        $ligne = $response->json();

        return redirect()->route('admin.lignes.show', $ligne['id'])
            ->with('success', "Ligne {$payload['numero']} créée. Ajoutez maintenant ses arrêts.");
    }

    public function show(string $id): View|RedirectResponse
    {
        $response = $this->api->get("/lignes/{$id}");

        if ($response->failed()) {
            return redirect()->route('admin.lignes.index')
                ->withErrors($this->api->erreurs($response, 'Ligne introuvable.'));
        }

        $ligne = $response->json();
        $arrets = collect($ligne['arrets'] ?? [])->sortBy('ordre')->values()->all();
        $ordreSuivant = (int) collect($arrets)->max('ordre') + 1;

        return view('admin.exploitation.lignes.show', compact('ligne', 'arrets', 'ordreSuivant'));
    }

    public function update(Request $request, string $id): RedirectResponse
    {
        $regles = $this->reglesLigne();
        $regles['numero'] = 'required|string|max:50';

        $response = $this->api->put("/admin/lignes/{$id}", $this->payloadLigne($request->validate($regles)));

        if ($response->failed()) {
            return back()->withErrors($this->api->erreurs($response, 'Erreur lors de la mise à jour de la ligne.'))->withInput();
        }

        return back()->with('success', 'Ligne mise à jour avec succès.');
    }

    public function destroy(string $id): RedirectResponse
    {
        $response = $this->api->delete("/admin/lignes/{$id}");

        if ($response->failed()) {
            return back()->withErrors($this->api->erreurs($response, 'Impossible de supprimer cette ligne.'));
        }

        return redirect()->route('admin.lignes.index')->with('success', 'Ligne supprimée avec succès.');
    }

    // ==========================================
    // ARRÊTS
    // ==========================================

    public function storeArret(Request $request, string $id): RedirectResponse
    {
        $response = $this->api->post("/admin/lignes/{$id}/arrets", $this->payloadArret($request->validate($this->reglesArret())));

        if ($response->failed()) {
            return back()->withErrors($this->api->erreurs($response, 'Erreur lors de l’ajout de l’arrêt.'))->withInput();
        }

        return redirect()->route('admin.lignes.show', $id)->with('success', 'Arrêt ajouté à la ligne.');
    }

    public function updateArret(Request $request, string $id, string $arretId): RedirectResponse
    {
        $response = $this->api->put("/admin/arrets/{$arretId}", $this->payloadArret($request->validate($this->reglesArret())));

        if ($response->failed()) {
            return back()->withErrors($this->api->erreurs($response, 'Erreur lors de la mise à jour de l’arrêt.'))->withInput();
        }

        return redirect()->route('admin.lignes.show', $id)->with('success', 'Arrêt mis à jour.');
    }

    public function destroyArret(string $id, string $arretId): RedirectResponse
    {
        $response = $this->api->delete("/admin/arrets/{$arretId}");

        if ($response->failed()) {
            return back()->withErrors($this->api->erreurs($response, 'Impossible de supprimer cet arrêt.'));
        }

        return redirect()->route('admin.lignes.show', $id)->with('success', 'Arrêt supprimé.');
    }

    // ------------------------------------------------------------------

    private function reglesLigne(): array
    {
        return [
            'numero' => 'nullable|string|max:50',
            'nom' => 'required|string|max:255',
            'couleur' => ['nullable', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'distance' => 'nullable|numeric|min:0',
            'tarif' => 'nullable|numeric|min:0',
        ];
    }

    private function payloadLigne(array $donnees): array
    {
        return [
            'numero' => isset($donnees['numero']) ? strtoupper(trim($donnees['numero'])) : null,
            'nom' => trim($donnees['nom']),
            'couleur' => $donnees['couleur'] ?? null,
            'distance' => isset($donnees['distance']) ? (float) $donnees['distance'] : null,
            'tarif' => isset($donnees['tarif']) ? (float) $donnees['tarif'] : null,
        ];
    }

    private function reglesArret(): array
    {
        return [
            'nom' => 'required|string|max:120',
            'ordre' => 'required|integer|min:1',
            'quartier' => 'nullable|string|max:120',
            'commune' => 'nullable|string|max:120',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
        ];
    }

    private function payloadArret(array $donnees): array
    {
        return [
            'nom' => trim($donnees['nom']),
            'ordre' => (int) $donnees['ordre'],
            'quartier' => $donnees['quartier'] ?? null,
            'commune' => $donnees['commune'] ?? null,
            'latitude' => isset($donnees['latitude']) ? (float) $donnees['latitude'] : null,
            'longitude' => isset($donnees['longitude']) ? (float) $donnees['longitude'] : null,
        ];
    }

    private function numeroSuivant(array $lignes): string
    {
        return GenerateurIdentifiant::suivantDepuis($lignes, 'numero', self::PREFIXE_LIGNE, self::CHIFFRES_LIGNE);
    }
}
