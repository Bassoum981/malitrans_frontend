<?php

namespace App\Http\Middleware;

use App\Services\MaliTransApiService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminAuthenticated
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = Session::get('admin_token');

        if (! $token) {
            return redirect()->route('admin.login')
                ->withErrors(['email' => 'Veuillez vous connecter pour accéder à l’administration.']);
        }

        // Le token JWT dure 24 h : on évite un aller-retour vers l'API s'il a déjà expiré.
        $exp = MaliTransApiService::expirationToken($token);

        if ($exp !== null && $exp <= time()) {
            Session::forget(['admin_token', 'admin_user']);

            return redirect()->route('admin.login')
                ->withErrors(['email' => 'Votre session a expiré. Veuillez vous reconnecter.']);
        }

        return $next($request);
    }
}
