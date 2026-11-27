<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\MaliTransApiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Rapports (API.md §5.10) : recettes du jour, écarts de caisse, anomalies et exports CSV.
 */
class RapportController extends Controller
{
    /** Durée maximale d'une période d'export imposée par l'API. */
    private const JOURS_MAX_EXPORT = 92;

    private const EXPORTS = [
        'ventes' => 'Ventes (billets et abonnements)',
        'versements' => 'Versements des receveurs',
        'validations' => 'Montées validées (abonnés, transferts)',
    ];

    public function __construct(private readonly MaliTransApiService $api) {}

    public function recettes(Request $request): View
    {
        $date = $request->validate(['date' => 'nullable|date_format:Y-m-d'])['date'] ?? now()->toDateString();
        $response = $this->api->get('/rapports/recettes', ['date' => $date]);

        return view('admin.rapports.recettes', [
            'date' => $date,
            'recettes' => $response->successful() ? $response->json() : null,
            'erreur' => $response->successful() ? null : ($response->json('message') ?: 'Recettes indisponibles.'),
        ]);
    }

    public function ecarts(Request $request): View
    {
        [$du, $au] = $this->periode($request, joursParDefaut: 30);
        $ecarts = collect($this->api->liste($this->api->get('/rapports/ecarts', ['du' => $du, 'au' => $au])))
            ->sortByDesc('dateVersement')->values()->all();

        return view('admin.rapports.ecarts', compact('du', 'au', 'ecarts'));
    }

    public function anomalies(Request $request): View
    {
        [$du, $au] = $this->periode($request, joursParDefaut: 30);
        $inclureResolues = $request->boolean('inclureResolues');

        $anomalies = collect($this->api->liste($this->api->get('/rapports/anomalies', [
            'du' => $du, 'au' => $au, 'inclureResolues' => $inclureResolues ? 'true' : 'false',
        ])))->sortByDesc('detecteeLe')->values()->all();

        return view('admin.rapports.anomalies', [
            'du' => $du, 'au' => $au, 'inclureResolues' => $inclureResolues, 'anomalies' => $anomalies,
            'parType' => collect($anomalies)->countBy('type')->sortDesc()->all(),
        ]);
    }

    public function exports(): View
    {
        return view('admin.rapports.exports', [
            'exports' => self::EXPORTS,
            'du' => now()->startOfMonth()->toDateString(),
            'au' => now()->toDateString(),
            'joursMax' => self::JOURS_MAX_EXPORT,
        ]);
    }

    /**
     * Relaie le fichier CSV de l'API (nom, encodage UTF-8 avec BOM et séparateur « ; » conservés).
     */
    public function telecharger(Request $request, string $type): Response|RedirectResponse
    {
        abort_unless(isset(self::EXPORTS[$type]), 404);
        [$du, $au] = $this->periode($request, joursParDefaut: 0, joursMax: self::JOURS_MAX_EXPORT);

        $response = $this->api->telecharger("/rapports/exports/{$type}.csv", ['du' => $du, 'au' => $au]);

        if ($response->failed()) {
            return back()->withErrors($this->api->erreurs($response, 'Export impossible pour cette période.'))->withInput();
        }

        return response($response->body(), 200, [
            'Content-Type' => $response->header('Content-Type') ?: 'text/csv; charset=UTF-8',
            'Content-Disposition' => $response->header('Content-Disposition') ?: "attachment; filename=\"malitrans-{$type}-{$du}-{$au}.csv\"",
            'Cache-Control' => 'no-store',
        ]);
    }

    /**
     * Période validée [du, au] au format Y-m-d. Par défaut : les N derniers jours jusqu'à aujourd'hui.
     *
     * @return array{0: string, 1: string}
     */
    private function periode(Request $request, int $joursParDefaut, ?int $joursMax = null): array
    {
        $d = $request->validate([
            'du' => 'nullable|date_format:Y-m-d',
            'au' => ['nullable', 'date_format:Y-m-d', Rule::when($request->filled('du'), 'after_or_equal:du')],
        ], ['au.after_or_equal' => 'La date de fin doit être postérieure ou égale à la date de début.']);

        $au = $d['au'] ?? now()->toDateString();
        $du = $d['du'] ?? Carbon::parse($au)->subDays($joursParDefaut)->toDateString();

        if ($joursMax !== null && Carbon::parse($du)->diffInDays(Carbon::parse($au)) + 1 > $joursMax) {
            abort(back()->withErrors(['au' => "La période ne peut pas dépasser {$joursMax} jours."])->withInput());
        }

        return [$du, $au];
    }
}
