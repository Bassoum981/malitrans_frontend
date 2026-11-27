<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\MaliTransApiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Trajets (affectations) : planification, cycle de vie et réaffectation après panne (voir API.md §5.5).
 */
class AffectationAdminController extends Controller
{
    /** Taille de page de la liste des trajets (max API : 100). */
    private const TAILLE_PAGE = 20;

    /** États de véhicule qui interdisent l'affectation à un trajet. */
    private const ETATS_INDISPONIBLES = ['EN_PANNE', 'EN_MAINTENANCE'];

    public function __construct(private readonly MaliTransApiService $api) {}

    public function index(Request $request): View
    {
        $filtres = $request->validate([
            'date' => 'nullable|date_format:Y-m-d',
            'ligneId' => 'nullable|integer',
            'page' => 'nullable|integer|min:1',
        ]);

        $page = $this->api->page($this->api->get('/admin/affectations', [
            'date' => $filtres['date'] ?? null,
            'ligneId' => $filtres['ligneId'] ?? null,
            'page' => max(0, (int) ($filtres['page'] ?? 1) - 1), // l'API compte à partir de 0
            'taille' => self::TAILLE_PAGE,
        ]));

        $nombreAReaffecter = count($this->api->liste($this->api->get('/admin/affectations/a-reaffecter')));

        return view('admin.exploitation.affectations.index', $this->referentiels() + [
            'affectations' => $page['contenu'],
            'pagination' => $page,
            'filtres' => $filtres,
            'nombreAReaffecter' => $nombreAReaffecter,
        ]);
    }

    public function create(): View
    {
        return view('admin.exploitation.affectations.create', $this->referentiels());
    }

    public function store(Request $request): RedirectResponse
    {
        $response = $this->api->post('/admin/affectations', $this->payload($request->validate($this->regles())));

        if ($response->failed()) {
            return back()->withErrors($this->api->erreurs($response, 'Erreur lors de la planification du trajet.'))->withInput();
        }

        $trajet = $response->json();

        return redirect()->route('admin.affectations.index', ['date' => $trajet['date'] ?? null])
            ->with('success', 'Trajet planifié avec succès.');
    }

    public function update(Request $request, string $id): RedirectResponse
    {
        $response = $this->api->put("/admin/affectations/{$id}", $this->payload($request->validate($this->regles())));

        if ($response->failed()) {
            return back()->withErrors($this->api->erreurs($response, 'Erreur lors de la modification du trajet.'))->withInput();
        }

        return back()->with('success', 'Trajet modifié avec succès.');
    }

    public function destroy(string $id): RedirectResponse
    {
        $response = $this->api->delete("/admin/affectations/{$id}");

        if ($response->failed()) {
            return back()->withErrors($this->api->erreurs($response, 'Impossible de supprimer ce trajet.'));
        }

        return back()->with('success', 'Trajet supprimé.');
    }

    // ==========================================
    // CYCLE DE VIE : /api/trajets/{id}/…
    // ==========================================

    public function demarrer(string $id): RedirectResponse
    {
        return $this->transition($this->api->post("/trajets/{$id}/demarrer"), 'Trajet démarré.', 'Impossible de démarrer ce trajet.');
    }

    public function terminer(string $id): RedirectResponse
    {
        return $this->transition($this->api->post("/trajets/{$id}/terminer"), 'Trajet terminé.', 'Impossible de terminer ce trajet.');
    }

    public function interrompre(Request $request, string $id): RedirectResponse
    {
        $donnees = $request->validate(['description' => 'required|string|max:1000']);

        return $this->transition(
            $this->api->post("/trajets/{$id}/interrompre", ['description' => trim($donnees['description'])]),
            'Trajet interrompu : le bus est passé en panne. Ses trajets suivants sont à réaffecter.',
            'Impossible d’interrompre ce trajet.'
        );
    }

    // ==========================================
    // RÉAFFECTATION APRÈS PANNE
    // ==========================================

    public function aReaffecter(): View
    {
        $affectations = $this->api->liste($this->api->get('/admin/affectations/a-reaffecter'));

        return view('admin.exploitation.affectations.a-reaffecter', $this->referentiels() + compact('affectations'));
    }

    // ------------------------------------------------------------------

    private function transition($response, string $succes, string $defaut): RedirectResponse
    {
        if ($response->failed()) {
            return back()->withErrors($this->api->erreurs($response, $defaut));
        }

        return back()->with('success', $succes);
    }

    /**
     * Listes utilisées par les formulaires : chauffeurs, véhicules (disponibles marqués) et lignes.
     */
    private function referentiels(): array
    {
        $vehicules = array_map(function (array $v) {
            $v['disponible'] = ! in_array($v['etat'] ?? null, self::ETATS_INDISPONIBLES, true);

            return $v;
        }, $this->api->liste($this->api->get('/admin/vehicules')));

        return [
            'chauffeurs' => $this->api->liste($this->api->get('/admin/employes/chauffeurs')),
            'vehicules' => $vehicules,
            'lignes' => $this->api->liste($this->api->get('/admin/lignes')),
        ];
    }

    private function regles(): array
    {
        $heure = ['required', 'string', 'regex:/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/'];

        return [
            'date' => 'required|date_format:Y-m-d',
            'heureDebut' => $heure,
            'heureFin' => array_merge($heure, ['after:heureDebut']),
            'chauffeurId' => 'required|integer',
            'vehiculeId' => 'required|integer',
            'ligneId' => 'required|integer',
        ];
    }

    private function payload(array $d): array
    {
        return [
            'date' => $d['date'],
            'heureDebut' => substr($d['heureDebut'], 0, 5),
            'heureFin' => substr($d['heureFin'], 0, 5),
            'chauffeurId' => (int) $d['chauffeurId'],
            'vehiculeId' => (int) $d['vehiculeId'],
            'ligneId' => (int) $d['ligneId'],
        ];
    }
}
