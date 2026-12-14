<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Garde en cache le HTML des pages publiques : sur l'hébergement mutualisé,
 * fabriquer une page coûte environ une seconde, la resservir quelques
 * millisecondes.
 *
 * Ne passent jamais par le cache : les visiteurs connectés, les adresses
 * avec paramètres, et la page qui suit un envoi de formulaire (elle porte
 * un message « merci » ou des erreurs propres à ce visiteur).
 *
 * Le jeton CSRF du premier visiteur est remplacé par un repère à la mise en
 * cache, puis par le jeton du visiteur courant à chaque service : les
 * formulaires restent valables pour tout le monde.
 *
 * Tout enregistrement d'un contenu dans le back-office change la version du
 * cache (voir AppServiceProvider) : la page suivante est refaite à neuf.
 */
final class CachePublicPage
{
    public const VERSION_KEY = 'page-cache:version';

    private const TTL_SECONDS = 600;

    private const CSRF_PLACEHOLDER = '__ESCAT_PAGE_CACHE_CSRF__';

    public static function invalidate(): void
    {
        Cache::forever(self::VERSION_KEY, Str::random(12));
    }

    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->isCacheable($request)) {
            return $next($request);
        }

        $key = 'page-cache:'.$this->version().':'.sha1($request->url());
        $html = Cache::get($key);

        if (is_string($html)) {
            return response(str_replace(self::CSRF_PLACEHOLDER, csrf_token(), $html), 200, [
                'Content-Type' => 'text/html; charset=UTF-8',
                'X-Page-Cache' => 'HIT',
            ]);
        }

        $response = $next($request);

        if ($this->isStorable($response)) {
            $token = csrf_token();
            Cache::put($key, str_replace($token, self::CSRF_PLACEHOLDER, (string) $response->getContent()), self::TTL_SECONDS);
            $response->headers->set('X-Page-Cache', 'MISS');
        }

        return $response;
    }

    private function isCacheable(Request $request): bool
    {
        if (! $request->isMethod('GET') || $request->getQueryString() !== null || $request->user() !== null) {
            return false;
        }

        if (! $request->hasSession()) {
            return false;
        }

        $session = $request->session();

        // Données « flash » (message de confirmation, erreurs, saisie à
        // reprendre) : la page est propre à ce visiteur.
        return $session->get('_flash.old', []) === [] && ! $session->has('errors');
    }

    private function isStorable(Response $response): bool
    {
        return $response->getStatusCode() === 200
            && str_contains((string) $response->headers->get('Content-Type'), 'text/html')
            && ! $response instanceof StreamedResponse
            && ! $response instanceof BinaryFileResponse
            && is_string($response->getContent())
            && $response->getContent() !== '';
    }

    private function version(): string
    {
        return (string) Cache::rememberForever(self::VERSION_KEY, static fn (): string => Str::random(12));
    }
}
