<?php

namespace App\Services;

use App\Exceptions\ApiSessionExpireeException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Session;

/**
 * Passerelle unique vers l'API Spring Boot MaliTrans (voir API.md).
 */
class MaliTransApiService
{
    protected string $baseUrl;

    public function __construct()
    {
        $this->baseUrl = rtrim(config('services.springboot.url', 'http://localhost:8080/api'), '/');
    }

    /**
     * Instance HTTP configurée avec le token JWT de l'utilisateur connecté.
     */
    protected function client(): PendingRequest
    {
        $pendingRequest = Http::baseUrl($this->baseUrl)
            ->acceptJson()
            ->timeout(10);

        if ($token = Session::get('admin_token')) {
            $pendingRequest->withToken($token);
        }

        return $pendingRequest;
    }

    public function get(string $endpoint, array $query = []): Response
    {
        return $this->verifier($this->client()->get($endpoint, array_filter($query, fn ($v) => $v !== null && $v !== '')));
    }

    public function post(string $endpoint, array $data = []): Response
    {
        return $this->verifier($this->client()->post($endpoint, $data));
    }

    public function put(string $endpoint, array $data = []): Response
    {
        return $this->verifier($this->client()->put($endpoint, $data));
    }

    public function patch(string $endpoint, array $data = []): Response
    {
        return $this->verifier($this->client()->patch($endpoint, $data));
    }

    public function delete(string $endpoint): Response
    {
        return $this->verifier($this->client()->delete($endpoint));
    }

    /**
     * Téléchargement d'un fichier (exports CSV) : réponse brute, sans Accept JSON.
     */
    public function telecharger(string $endpoint, array $query = []): Response
    {
        $request = Http::baseUrl($this->baseUrl)->timeout(60);

        if ($token = Session::get('admin_token')) {
            $request->withToken($token);
        }

        return $this->verifier($request->get($endpoint, array_filter($query)));
    }

    // ------------------------------------------------------------------
    // Lecture des réponses
    // ------------------------------------------------------------------

    /**
     * Liste d'éléments, que la réponse soit un tableau simple ou une page `{contenu: [...]}`.
     */
    public function liste(Response $response): array
    {
        if (! $response->successful()) {
            return [];
        }

        $data = $response->json() ?? [];

        return is_array($data) && array_key_exists('contenu', $data) ? ($data['contenu'] ?? []) : $data;
    }

    /**
     * Page normalisée d'une liste paginée (`page`, `taille`, `totalElements`, `totalPages`, `contenu`).
     */
    public function page(Response $response): array
    {
        $data = $response->successful() ? ($response->json() ?? []) : [];

        return [
            'contenu' => $data['contenu'] ?? [],
            'page' => (int) ($data['page'] ?? 0),
            'taille' => (int) ($data['taille'] ?? 20),
            'totalElements' => (int) ($data['totalElements'] ?? 0),
            'totalPages' => (int) ($data['totalPages'] ?? 0),
        ];
    }

    /**
     * Objet unique, ou null en cas d'échec (404, etc.).
     */
    public function objet(Response $response): ?array
    {
        return $response->successful() ? $response->json() : null;
    }

    /**
     * Erreurs prêtes pour `withErrors()` : erreurs de validation par champ, sinon le message de l'API.
     */
    public function erreurs(Response $response, string $defaut = 'Une erreur est survenue.'): array
    {
        $validation = $response->json('validationErrors');

        if (is_array($validation) && $validation !== []) {
            return $validation;
        }

        return ['api' => $response->json('message') ?: $defaut];
    }

    // ------------------------------------------------------------------
    // Session / token
    // ------------------------------------------------------------------

    /**
     * Date d'expiration (timestamp) contenue dans le JWT, sans vérification de signature.
     */
    public static function expirationToken(?string $token): ?int
    {
        if (! $token || substr_count($token, '.') !== 2) {
            return null;
        }

        $payload = json_decode(base64_decode(strtr(explode('.', $token)[1], '-_', '+/')), true);

        return isset($payload['exp']) ? (int) $payload['exp'] : null;
    }

    /**
     * Un 403 avec un token expiré signifie que la session doit être renouvelée.
     * Sans token (connexion : compte suspendu) ou avec un token valide (rôle insuffisant),
     * la réponse est renvoyée telle quelle au contrôleur.
     */
    protected function verifier(Response $response): Response
    {
        if ($response->status() === 403) {
            $exp = self::expirationToken(Session::get('admin_token'));

            if ($exp !== null && $exp <= time()) {
                throw new ApiSessionExpireeException;
            }
        }

        return $response;
    }
}
