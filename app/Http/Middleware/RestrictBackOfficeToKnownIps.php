<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * N'ouvre le back-office qu'aux adresses IP déclarées.
 *
 * Tant que `ADMIN_IP_ALLOWLIST` est vide, ce filtre laisse tout passer. C'est
 * délibéré : une liste oubliée au moment d'une mise en ligne vous enfermerait
 * dehors, sans aucun moyen de rentrer sans accès au serveur.
 *
 * Le refus prend la forme d'un 404 et non d'un 403 : un 403 confirmerait à
 * qui tombe dessus qu'il a trouvé la bonne adresse.
 */
class RestrictBackOfficeToKnownIps
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! self::allows($request)) {
            Log::channel('auth')->warning('Back-office : adresse IP refusée.', [
                'ip' => $request->ip(),
                'chemin' => $request->path(),
            ]);

            abort(404);
        }

        return $next($request);
    }

    public static function allows(Request $request): bool
    {
        /** @var array<int, string> $autorisees */
        $autorisees = config('admin.ip_allowlist', []);

        return $autorisees === [] || in_array($request->ip(), $autorisees, true);
    }
}
