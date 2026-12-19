<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        if (! $user->is_active) {
            auth()->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'email' => __('Votre compte est désactivé. Veuillez contacter l’administration.'),
            ]);
        }

        if (! $user->hasRole(...$roles)) {
            abort(403, __('Accès non autorisé pour votre profil.'));
        }

        return $next($request);
    }
}
