<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequirePasswordChange
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()?->password_change_required
            || $request->routeIs('profile.edit', 'profile.password', 'logout')) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Modifiez votre mot de passe temporaire pour continuer.'], 403);
        }

        return redirect()->route('profile.edit');
    }
}
