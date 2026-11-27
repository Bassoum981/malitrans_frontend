<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\MaliTransApiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Comptes passagers (voir API.md §5.1) : liste paginée, création en agence, fiche (billets + abonnements),
 * modification, suppression. La suspension passe par UtilisateurAdminController (commune à tous les comptes).
 */
class PassagerAdminController extends Controller
{
    private const TAILLE_PAGE = 20;

    public function __construct(private readonly MaliTransApiService $api) {}

    public function index(Request $request): View
    {
        $numero = max(1, (int) $request->integer('page', 1));
        $page = $this->api->page($this->api->get('/auth/passagers', ['page' => $numero - 1, 'taille' => self::TAILLE_PAGE]));

        return view('admin.passagers.index', ['passagers' => $page['contenu'], 'pagination' => $page]);
    }

    /**
     * Création d'un compte passager (inscription publique de l'API, utilisée par l'agence).
     */
    public function store(Request $request): RedirectResponse
    {
        $response = $this->api->post('/auth/passagers/inscription', $this->payload($request, creation: true));

        if ($response->failed()) {
            return back()->withErrors($this->api->erreurs($response, 'Erreur lors de la création du compte.'))
                ->withInput($request->except('motDePasse'));
        }

        return redirect()->route('admin.passagers.show', $response->json('id'))
            ->with('success', 'Compte passager créé. Vous pouvez lui souscrire un abonnement.');
    }

    public function show(string $id): View|RedirectResponse
    {
        $response = $this->api->get("/auth/passagers/{$id}");

        if ($response->failed()) {
            return redirect()->route('admin.passagers.index')->withErrors($this->api->erreurs($response, 'Passager introuvable.'));
        }

        $offre = $this->api->get('/configurations-abonnement/active');

        return view('admin.passagers.show', [
            'passager' => $response->json(),
            'abonnements' => $this->api->liste($this->api->get("/titres-transport/passager/{$id}")),
            'billets' => $this->api->liste($this->api->get("/billets/passager/{$id}")),
            'offreActive' => $offre->successful() ? $offre->json() : null,
        ]);
    }

    public function update(Request $request, string $id): RedirectResponse
    {
        $response = $this->api->put("/auth/passagers/{$id}", $this->payload($request, creation: false));

        if ($response->failed()) {
            return back()->withErrors($this->api->erreurs($response, 'Erreur lors de la mise à jour du compte.'))
                ->withInput($request->except('motDePasse'));
        }

        return back()->with('success', 'Compte passager mis à jour.');
    }

    public function destroy(string $id): RedirectResponse
    {
        $response = $this->api->delete("/auth/passagers/{$id}");

        if ($response->failed()) {
            return back()->withErrors($this->api->erreurs($response, 'Impossible de supprimer ce compte.'));
        }

        return redirect()->route('admin.passagers.index')->with('success', 'Compte passager supprimé.');
    }

    private function payload(Request $request, bool $creation): array
    {
        $d = $request->validate([
            'nom' => 'required|string|max:100',
            'prenom' => 'required|string|max:100',
            'email' => 'required|email|max:150',
            'telephone' => 'required|string|max:30',
            'adresse' => 'nullable|string|max:255',
            'motDePasse' => ($creation ? 'required' : 'nullable').'|string|min:6|max:100',
        ]);

        $payload = array_map(fn ($v) => is_string($v) ? (trim($v) === '' ? null : trim($v)) : $v, $d);

        if (empty($payload['motDePasse'])) {
            unset($payload['motDePasse']);
        }

        return $payload + ['adresse' => null];
    }
}
