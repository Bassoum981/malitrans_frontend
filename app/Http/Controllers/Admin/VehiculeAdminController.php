<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\MaliTransApiService;
use App\Support\GenerateurIdentifiant;
use App\Support\Statuts;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Flotte : véhicules et leur état (voir API.md §5.4).
 */
class VehiculeAdminController extends Controller
{
    /** Série des numéros de bus générés : B-01, B-02… */
    private const PREFIXE_BUS = 'B';

    private const CHIFFRES_BUS = 2;

    public function __construct(private readonly MaliTransApiService $api) {}

    public function index(): View
    {
        $vehicules = $this->api->liste($this->api->get('/admin/vehicules'));

        return view('admin.exploitation.vehicules.index', compact('vehicules'));
    }

    public function create(): View
    {
        $numeroBus = $this->numeroSuivant($this->api->liste($this->api->get('/admin/vehicules')));

        return view('admin.exploitation.vehicules.create', compact('numeroBus'));
    }

    public function store(Request $request): RedirectResponse
    {
        $payload = $this->payload($request->validate($this->regles()), $request);

        if (empty($payload['numeroBus'])) {
            $payload['numeroBus'] = $this->numeroSuivant($this->api->liste($this->api->get('/admin/vehicules')));
        }

        $response = $this->api->post('/admin/vehicules', $payload);

        if ($response->failed()) {
            return back()->withErrors($this->api->erreurs($response, 'Erreur lors de l’enregistrement du véhicule.'))->withInput();
        }

        return redirect()->route('admin.vehicules.index')
            ->with('success', "Véhicule {$payload['numeroBus']} enregistré avec succès.");
    }

    public function update(Request $request, string $id): RedirectResponse
    {
        $response = $this->api->put("/admin/vehicules/{$id}", $this->payload($request->validate($this->regles()), $request));

        if ($response->failed()) {
            return back()->withErrors($this->api->erreurs($response, 'Erreur lors de la mise à jour du véhicule.'))->withInput();
        }

        return back()->with('success', 'Véhicule mis à jour avec succès.');
    }

    public function changerEtat(Request $request, string $id): RedirectResponse
    {
        $donnees = $request->validate(['etat' => ['required', Rule::in(array_keys(Statuts::VEHICULE))]]);
        $response = $this->api->patch("/admin/vehicules/{$id}/etat", $donnees);

        if ($response->failed()) {
            return back()->withErrors($this->api->erreurs($response, 'Impossible de changer l’état du véhicule.'));
        }

        return back()->with('success', 'État du véhicule : '.Statuts::libelle(Statuts::VEHICULE, $donnees['etat']).'.');
    }

    public function destroy(string $id): RedirectResponse
    {
        $response = $this->api->delete("/admin/vehicules/{$id}");

        if ($response->failed()) {
            return back()->withErrors($this->api->erreurs($response, 'Impossible de supprimer ce véhicule.'));
        }

        return back()->with('success', 'Véhicule supprimé.');
    }

    // ------------------------------------------------------------------

    private function regles(): array
    {
        return [
            'numeroBus' => 'nullable|string|max:30',
            'immatriculation' => 'required|string|max:30',
            'marque' => 'nullable|string|max:60',
            'modele' => 'nullable|string|max:60',
            'annee' => 'nullable|integer|between:1950,2100',
            'capaciteAssise' => 'required|integer|min:0',
            'capaciteDebout' => 'required|integer|min:0',
            'kilometrage' => 'nullable|numeric|min:0',
            'carburant' => 'nullable|numeric|min:0',
            'etat' => ['required', Rule::in(array_keys(Statuts::VEHICULE))],
            'gpsActif' => 'nullable|boolean',
        ];
    }

    private function payload(array $d, Request $request): array
    {
        $texte = fn (string $cle) => isset($d[$cle]) ? trim($d[$cle]) : null;

        return [
            'numeroBus' => $texte('numeroBus') ? strtoupper($texte('numeroBus')) : null,
            'immatriculation' => strtoupper($texte('immatriculation')),
            'marque' => $texte('marque'),
            'modele' => $texte('modele'),
            'annee' => isset($d['annee']) ? (int) $d['annee'] : null,
            'capaciteAssise' => (int) $d['capaciteAssise'],
            'capaciteDebout' => (int) $d['capaciteDebout'],
            'kilometrage' => isset($d['kilometrage']) ? (float) $d['kilometrage'] : null,
            'carburant' => isset($d['carburant']) ? (float) $d['carburant'] : null,
            'etat' => $d['etat'],
            'gpsActif' => $request->boolean('gpsActif'),
        ];
    }

    private function numeroSuivant(array $vehicules): string
    {
        return GenerateurIdentifiant::suivantDepuis($vehicules, 'numeroBus', self::PREFIXE_BUS, self::CHIFFRES_BUS);
    }
}
