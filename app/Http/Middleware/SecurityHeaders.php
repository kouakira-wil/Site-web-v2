<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * En-têtes de sécurité posés sur toutes les réponses.
 *
 * La politique de contenu ne restreint pas les scripts : Livewire, Alpine et
 * le gabarit en écrivent dans la page. Elle interdit en revanche d'encadrer
 * le site, de détourner ses adresses relatives et d'envoyer ses formulaires
 * ailleurs.
 */
final class SecurityHeaders
{
    private const HEADERS = [
        'X-Content-Type-Options' => 'nosniff',
        'X-Frame-Options' => 'SAMEORIGIN',
        'Referrer-Policy' => 'strict-origin-when-cross-origin',
        'Permissions-Policy' => 'camera=(), microphone=(), geolocation=(), payment=()',
        'Content-Security-Policy' => "base-uri 'self'; object-src 'none'; frame-ancestors 'self'; form-action 'self'",
    ];

    private const HSTS = 'max-age=31536000';

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        foreach (self::HEADERS as $name => $value) {
            $response->headers->set($name, $value);
        }

        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', self::HSTS);
        }

        // Inutile d'annoncer la version de PHP aux robots.
        if (! headers_sent()) {
            header_remove('X-Powered-By');
        }

        return $response;
    }
}
