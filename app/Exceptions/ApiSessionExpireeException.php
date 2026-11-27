<?php

namespace App\Exceptions;

use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Session;
use RuntimeException;

/**
 * Levée quand l'API refuse le token JWT parce qu'il a expiré.
 */
class ApiSessionExpireeException extends RuntimeException
{
    public function render(): RedirectResponse
    {
        Session::forget(['admin_token', 'admin_user']);

        return redirect()->route('admin.login')
            ->withErrors(['email' => 'Votre session a expiré. Veuillez vous reconnecter.']);
    }
}
