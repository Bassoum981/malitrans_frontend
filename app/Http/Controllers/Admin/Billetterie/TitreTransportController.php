<?php

namespace App\Http\Controllers\Admin\Billetterie;

use App\Http\Controllers\Controller;
use App\Services\MaliTransApiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/**
 * Abonnements (titres de transport) : souscription en agence, suspension, QR signé (voir API.md §5.7).
 */
class TitreTransportController extends Controller
{
    private const TAILLE_PAGE = 20;

    /** Nombre de passagers proposés dans la liste de souscription (taille maximale d'une page API). */
    private const PASSAGERS_PROPOSES = 100;

    /** Format d'un code d'abonnement (ex. PASS-2026-0EA4BEA1), contrôlé avant de l'insérer dans une URL d'API. */
    private const FORMAT_CODE = '[A-Za-z0-9-]{3,40}';

    public function __construct(private readonly MaliTransApiService $api) {}

    public function index(Request $request): View
    {
        $numero = max(1, (int) $request->integer('page', 1));
        $page = $this->api->page($this->api->get('/titres-transport', ['page' => $numero - 1, 'taille' => self::TAILLE_PAGE]));

        $offreResp = $this->api->get('/configurations-abonnement/active');
        $passagers = $this->api->liste($this->api->get('/auth/passagers', ['taille' => self::PASSAGERS_PROPOSES]));

        return view('admin.billetterie.titres.index', [
            'titresTransport' => $page['contenu'],
            'pagination' => $page,
            'offreActive' => $offreResp->successful() ? $offreResp->json() : null,
            'passagers' => $passagers,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $donnees = $request->validate(['passagerId' => 'required|integer|min:1']);
        $response = $this->api->post('/titres-transport/souscrire', ['passagerId' => (int) $donnees['passagerId']]);

        if ($response->failed()) {
            return back()->withErrors($this->api->erreurs($response, 'Erreur lors de la souscription.'))->withInput();
        }

        $titre = $response->json();

        return back()->with('success', sprintf(
            'Abonnement %s souscrit pour %s (%s FCFA), valable jusqu’au %s.',
            $titre['codeTitre'] ?? '',
            $titre['passagerNomComplet'] ?? 'le passager',
            number_format($titre['montantPaye'] ?? 0, 0, ',', ' '),
            isset($titre['dateFin']) ? Carbon::parse($titre['dateFin'])->format('d/m/Y H:i') : '—'
        ));
    }

    public function suspendre(string $code): RedirectResponse
    {
        return $this->changerStatut($code, 'suspendre', 'Abonnement suspendu : il sera refusé au contrôle.');
    }

    public function reactiver(string $code): RedirectResponse
    {
        return $this->changerStatut($code, 'reactiver', 'Abonnement réactivé.');
    }

    /**
     * QR signé de l'abonnement (JSON pour la modale d'affichage).
     */
    public function qr(string $code): JsonResponse
    {
        $this->verifierCode($code);
        $response = $this->api->get('/titres-transport/'.rawurlencode($code).'/qr');

        if ($response->failed()) {
            return response()->json(['message' => $response->json('message') ?: 'QR indisponible.'], $response->status());
        }

        return response()->json($response->json());
    }

    // ------------------------------------------------------------------

    private function changerStatut(string $code, string $action, string $succes): RedirectResponse
    {
        $this->verifierCode($code);
        $response = $this->api->post('/titres-transport/'.rawurlencode($code)."/{$action}");

        if ($response->failed()) {
            return back()->withErrors($this->api->erreurs($response, 'Opération impossible sur cet abonnement.'));
        }

        return back()->with('success', $succes);
    }

    private function verifierCode(string $code): void
    {
        abort_unless(preg_match('/^'.self::FORMAT_CODE.'$/', $code) === 1, 404);
    }
}
