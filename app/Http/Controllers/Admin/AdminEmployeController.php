<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\MaliTransApiService;
use App\Support\GenerateurIdentifiant;
use App\Support\TypesEmployes;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * CRUD des six types d'employés : /api/admin/employes/{type} (voir API.md §5.2).
 *
 * Le type est fourni par la route (`->defaults('type', …)` dans routes/web.php), lu via type().
 * Libellés, champs et règles de chaque type : App\Support\TypesEmployes. Vues génériques : admin.employes.index / create.
 */
class AdminEmployeController extends Controller
{
    public function __construct(private readonly MaliTransApiService $api) {}

    public function index(): View
    {
        $type = $this->type();

        return view('admin.employes.index', [
            'config' => TypesEmployes::get($type),
            'employes' => $this->api->liste($this->api->get($this->endpoint($type))),
        ]);
    }

    public function create(): View
    {
        $type = $this->type();
        $employes = $this->api->liste($this->api->get($this->endpoint($type)));

        return view('admin.employes.create', [
            'config' => TypesEmployes::get($type),
            'auto' => $this->identifiantsSuivants($type, $employes),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $type = $this->type();
        $payload = $this->payload($request->validate(TypesEmployes::regles($type, creation: true)));

        // Identifiants laissés vides : générés à partir de la liste à jour.
        $auto = ['matricule', ...array_keys($this->champsAuto($type))];
        if (collect($auto)->contains(fn ($champ) => empty($payload[$champ]))) {
            $suivants = $this->identifiantsSuivants($type, $this->api->liste($this->api->get($this->endpoint($type))));
            foreach ($suivants as $champ => $valeur) {
                $payload[$champ] = ($payload[$champ] ?? null) ?: $valeur;
            }
        }

        $response = $this->api->post($this->endpoint($type), $payload);

        if ($response->failed()) {
            return back()->withErrors($this->api->erreurs($response, 'Erreur lors de la création.'))
                ->withInput($request->except('motDePasse'));
        }

        return redirect()->route("admin.{$type}.index")
            ->with('success', TypesEmployes::get($type)['libelle'].' créé avec succès (matricule : '.$payload['matricule'].').');
    }

    public function update(Request $request, string $id): RedirectResponse
    {
        $type = $this->type();
        $response = $this->api->put($this->endpoint($type)."/{$id}", $this->payload($request->validate(TypesEmployes::regles($type, creation: false))));

        if ($response->failed()) {
            return back()->withErrors($this->api->erreurs($response, 'Erreur lors de la mise à jour.'))
                ->withInput($request->except('motDePasse'));
        }

        return redirect()->route("admin.{$type}.index")
            ->with('success', TypesEmployes::get($type)['libelle'].' mis à jour avec succès.');
    }

    public function destroy(string $id): RedirectResponse
    {
        $type = $this->type();
        $response = $this->api->delete($this->endpoint($type)."/{$id}");

        if ($response->failed()) {
            return back()->withErrors($this->api->erreurs($response, 'Impossible de supprimer cet employé.'));
        }

        return redirect()->route("admin.{$type}.index")
            ->with('success', TypesEmployes::get($type)['libelle'].' supprimé avec succès.');
    }

    // ------------------------------------------------------------------

    /**
     * Type d'employé porté par la route (`->defaults('type', …)`).
     */
    private function type(): string
    {
        $type = (string) request()->route('type');
        abort_unless(TypesEmployes::existe($type), 404);

        return $type;
    }

    private function endpoint(string $type): string
    {
        return "/admin/employes/{$type}";
    }

    /**
     * Corps envoyé à l'API : uniquement les champs connus, chaînes vides converties en null,
     * mot de passe omis s'il n'est pas renseigné (modification).
     */
    private function payload(array $donnees): array
    {
        $payload = array_map(fn ($v) => is_string($v) ? (trim($v) === '' ? null : trim($v)) : $v, $donnees) + ['matricule' => null];

        if (empty($payload['motDePasse'])) {
            unset($payload['motDePasse']);
        }

        if (isset($payload['salaire'])) {
            $payload['salaire'] = (float) $payload['salaire'];
        }

        return $payload;
    }

    /** Champs générés automatiquement en plus du matricule : nom du champ => préfixe de série. */
    private function champsAuto(string $type): array
    {
        return collect(TypesEmployes::get($type)['champs'])->filter(fn ($c) => isset($c['auto']))->map(fn ($c) => $c['auto'])->all();
    }

    /**
     * Prochains identifiants (matricule et champs « auto ») à partir de la liste des employés du type.
     */
    private function identifiantsSuivants(string $type, array $employes): array
    {
        $suivants = ['matricule' => GenerateurIdentifiant::suivantDepuis($employes, 'matricule', TypesEmployes::get($type)['prefixe'])];

        foreach ($this->champsAuto($type) as $champ => $prefixe) {
            $suivants[$champ] = GenerateurIdentifiant::suivantDepuis($employes, $champ, $prefixe);
        }

        return $suivants;
    }
}
