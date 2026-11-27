<?php

namespace App\Http\Controllers;

use App\Services\MaliTransApiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;

class AdminAuthController extends Controller
{
    /**
     * Rôles autorisés à se connecter au back-office d'administration.
     */
    private const ROLES_AUTORISES = ['ROLE_ADMIN'];

    public function __construct(private readonly MaliTransApiService $api) {}

    public function showLoginForm()
    {
        if (Session::has('admin_token')) {
            return redirect()->route('admin.dashboard');
        }

        return view('admin.auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $response = $this->api->post('/auth/connexion', [
            'email' => $credentials['email'],
            'motDePasse' => $credentials['password'],
        ]);

        if ($response->failed()) {
            $message = match ($response->status()) {
                401 => 'Email ou mot de passe incorrect.',
                403 => $response->json('message') ?: 'Ce compte est suspendu ou inactif.',
                default => $response->json('message') ?: 'Connexion impossible pour le moment.',
            };

            return back()->withErrors(['email' => $message])->onlyInput('email');
        }

        $data = $response->json();

        if (! in_array($data['role'] ?? null, self::ROLES_AUTORISES, true)) {
            return back()->withErrors([
                'email' => 'Ce compte n’a pas accès à l’administration.',
            ])->onlyInput('email');
        }

        $request->session()->regenerate();
        Session::put('admin_token', $data['token'] ?? $data['accessToken'] ?? null);
        Session::put('admin_user', collect($data)->except(['token', 'accessToken', 'type'])->all());

        return redirect()->intended(route('admin.dashboard'))
            ->with('success', 'Connexion réussie. Bienvenue sur le panneau d\'administration.');
    }

    public function logout(Request $request)
    {
        Session::forget(['admin_token', 'admin_user']);
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login')
            ->with('success', 'Vous avez été déconnecté avec succès.');
    }
}
