<?php

namespace UrbanCare\Container;

use App\Http\Requests\Report\StoreReportRequest;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class ServiceRoutes
{
    public function handle(Request $request, Closure $next): Response
    {
        $service = getenv('URBANCARE_SERVICE');
        abort_unless(in_array($service, ['authentication', 'main', 'agent'], true), 503);

        $path = $request->decodedPath();
        $owner = match (true) {
            preg_match('~^(connexion|inscription|deconnexion|mot-de-passe-oublie|reinitialiser-mot-de-passe|profil)(/|$)~', $path) === 1,
            preg_match('~^admin/utilisateurs(/|$)~', $path) === 1 => 'authentication',
            preg_match('~^agent(/|$)~', $path) === 1,
            preg_match('~^admin/(signalements|carte)(/|$)~', $path) === 1 => 'agent',
            default => 'main',
        };

        abort_unless($path === 'up' || $owner === $service, 404);

        $response = $next($request);
        $response->headers->set('X-UrbanCare-Service', $service);

        return $response;
    }
}

final class RequireReportPhoto extends StoreReportRequest
{
    public function rules(): array
    {
        $rules = parent::rules();
        $rules['images'][0] = 'required';

        return $rules;
    }

    public function messages(): array
    {
        return parent::messages() + ['images.required' => 'Veuillez joindre au moins une photo du problème.'];
    }
}
