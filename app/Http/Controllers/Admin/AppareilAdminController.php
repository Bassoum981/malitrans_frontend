<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\MaliTransApiService;
use App\Support\GenerateurIdentifiant;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Terminaux POS : enrôlement et révocation (voir API.md §5.9 et §7.1).
 */
class AppareilAdminController extends Controller
{
    /** Série des codes d'appareil générés : P01, P02… (API : 2 à 8 majuscules ou chiffres). */
    private const PREFIXE_CODE = 'P';

    private const CHIFFRES_CODE = 2;

    /** En-tête X.509 (SubjectPublicKeyInfo) fixe d'une clé publique Ed25519 : 12 octets, suivis des 32 octets de la clé. */
    private const PREFIXE_X509_ED25519 = "\x30\x2A\x30\x05\x06\x03\x2B\x65\x70\x03\x21\x00";

    public function __construct(private readonly MaliTransApiService $api) {}

    public function index(): View
    {
        $appareils = collect($this->api->liste($this->api->get('/admin/appareils')))
            ->sortBy([['actif', 'desc'], ['code', 'asc']])->values()->all();

        return view('admin.appareils.index', [
            'appareils' => $appareils,
            'codeSuivant' => $this->codeSuivant($appareils),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $donnees = $request->validate([
            'code' => ['nullable', 'string', 'regex:/^[A-Za-z0-9]{2,8}$/'],
            'libelle' => 'nullable|string|max:100',
            'clePublique' => ['required', 'string', 'max:512', $this->regleClePublique()],
        ], [
            'code.regex' => 'Code : 2 à 8 lettres ou chiffres (ex : P01).',
        ]);

        $code = strtoupper(trim($donnees['code'] ?? ''))
            ?: $this->codeSuivant($this->api->liste($this->api->get('/admin/appareils')));

        $response = $this->api->post('/admin/appareils', [
            'code' => $code,
            'libelle' => isset($donnees['libelle']) ? trim($donnees['libelle']) : null,
            'clePublique' => preg_replace('/\s+/', '', $donnees['clePublique']),
        ]);

        if ($response->failed()) {
            return back()->withErrors($this->api->erreurs($response, 'Erreur lors de l’enrôlement.'))->withInput();
        }

        return back()->with('success', "Appareil {$code} enrôlé : il peut charger ses données et vendre hors ligne.");
    }

    public function revoquer(string $id): RedirectResponse
    {
        $response = $this->api->post("/admin/appareils/{$id}/revoquer");

        if ($response->failed()) {
            return back()->withErrors($this->api->erreurs($response, 'Impossible de révoquer cet appareil.'));
        }

        return back()->with('success', 'Appareil '.($response->json('code') ?? '').' révoqué : ses ventes postérieures seront rejetées.');
    }

    // ------------------------------------------------------------------

    private function codeSuivant(array $appareils): string
    {
        return GenerateurIdentifiant::suivantDepuis($appareils, 'code', self::PREFIXE_CODE, self::CHIFFRES_CODE, '');
    }

    /**
     * Clé publique Ed25519 en Base64 X.509 : 44 octets, dont l'en-tête fixe (commence toujours par « MCowBQYDK2VwAyEA »).
     */
    private function regleClePublique(): Closure
    {
        return function (string $attribut, mixed $valeur, Closure $echec) {
            $brut = base64_decode(preg_replace('/\s+/', '', (string) $valeur), true);

            if ($brut === false || strlen($brut) !== 44 || ! str_starts_with($brut, self::PREFIXE_X509_ED25519)) {
                $echec('Clé publique invalide : une clé Ed25519 en Base64 X.509 est attendue (elle commence par « MCowBQYDK2VwAyEA »).');
            }
        };
    }
}
