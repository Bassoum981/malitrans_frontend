<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\MaliTransApiService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Tableau de bord : une seule requête pour tout l'écran (GET /rapports/tableau-de-bord, API.md §5.10).
 */
class TableauDeBordController extends Controller
{
    public function __construct(private readonly MaliTransApiService $api) {}

    public function __invoke(Request $request): View
    {
        $date = $request->validate(['date' => 'nullable|date_format:Y-m-d'])['date'] ?? now()->toDateString();
        $response = $this->api->get('/rapports/tableau-de-bord', ['date' => $date]);

        return view('admin.dashboard', [
            'date' => $date,
            'tdb' => $response->successful() ? $response->json() : null,
            'erreur' => $response->successful() ? null : ($response->json('message') ?: 'Tableau de bord indisponible.'),
        ]);
    }
}
