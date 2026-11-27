<?php

namespace App\Http\Controllers\Admin\Caisse;

use App\Http\Controllers\Controller;
use App\Services\MaliTransApiService;
use App\Support\Statuts;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Services receveur et versements des espèces (voir API.md §5.8).
 *
 * Cycle : le receveur ouvre puis clôture son service (app POS), le caissier ou l'admin saisit le versement.
 * Écart = montant remis − montant encaissé ; un commentaire est obligatoire si l'écart n'est pas nul.
 */
class ServiceReceveurController extends Controller
{
    public function __construct(private readonly MaliTransApiService $api) {}

    public function index(Request $request): View
    {
        $statut = $request->validate([
            'statut' => ['nullable', Rule::in(array_keys(Statuts::SERVICE))],
        ])['statut'] ?? 'CLOTURE';

        $services = $this->api->liste($this->api->get('/services-receveur', ['statut' => $statut]));

        // Services versés : les plus récents d'abord (l'API trie par date de clôture croissante).
        if ($statut === 'VERSE') {
            $services = collect($services)->sortByDesc('dateVersement')->values()->all();
        }

        return view('admin.caisse.services.index', [
            'statut' => $statut,
            'services' => $services,
            'totaux' => [
                'nombre' => count($services),
                'encaisse' => collect($services)->sum('montantEncaisse'),
                'ecarts' => collect($services)->sum(fn ($s) => (float) ($s['ecart'] ?? 0)),
            ],
        ]);
    }

    public function show(string $id): View|RedirectResponse
    {
        $response = $this->api->get("/services-receveur/{$id}");

        if ($response->failed()) {
            return redirect()->route('admin.caisse.services.index')->withErrors($this->api->erreurs($response, 'Service introuvable.'));
        }

        return view('admin.caisse.services.show', ['service' => $response->json()]);
    }

    public function cloturer(string $id): RedirectResponse
    {
        $response = $this->api->post("/services-receveur/{$id}/cloturer");

        if ($response->failed()) {
            return back()->withErrors($this->api->erreurs($response, 'Impossible de clôturer ce service.'));
        }

        return redirect()->route('admin.caisse.services.index', ['statut' => 'CLOTURE'])
            ->with('success', 'Service clôturé : il est maintenant en attente de versement.');
    }

    public function versement(Request $request, string $id): RedirectResponse
    {
        $donnees = $request->validate([
            'montantRemis' => 'required|numeric|min:0',
            'commentaire' => 'nullable|string|max:500',
        ]);

        $commentaire = isset($donnees['commentaire']) ? trim($donnees['commentaire']) : null;
        $response = $this->api->post("/services-receveur/{$id}/versement", [
            'montantRemis' => (float) $donnees['montantRemis'],
            'commentaire' => $commentaire === '' ? null : $commentaire,
        ]);

        if ($response->failed()) {
            return back()->withErrors($this->api->erreurs($response, 'Erreur lors de l’enregistrement du versement.'))->withInput();
        }

        $service = $response->json();
        $ecart = (float) ($service['ecart'] ?? 0);

        return redirect()->route('admin.caisse.services.index', ['statut' => 'CLOTURE'])->with('success', sprintf(
            'Versement de %s enregistré pour %s%s.',
            self::fcfa($service['montantRemis'] ?? $donnees['montantRemis']),
            $service['receveurNomComplet'] ?? 'le receveur',
            $ecart != 0 ? ' — écart de '.self::fcfa($ecart, signe: true) : ', sans écart'
        ));
    }

    private static function fcfa(float|int|string $montant, bool $signe = false): string
    {
        $m = (float) $montant;

        return ($signe && $m > 0 ? '+' : '').number_format($m, 0, ',', ' ').' FCFA';
    }
}
