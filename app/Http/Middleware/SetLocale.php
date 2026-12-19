<?php

namespace App\Http\Middleware;

use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $supported = \App\Support\Locales::codes();
        $locale = $request->session()->get('locale')
            ?? $request->user()?->locale
            ?? config('app.locale', 'fr');

        if (! in_array($locale, $supported, true)) {
            $locale = 'fr';
        }

        app()->setLocale($locale);
        Carbon::setLocale($locale);

        return $next($request);
    }
}
