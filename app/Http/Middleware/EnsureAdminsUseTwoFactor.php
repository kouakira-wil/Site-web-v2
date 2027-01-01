<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Exige un second facteur confirmé pour les comptes `admin`.
 *
 * Fortify installe déjà le code à usage unique, mais le laisse facultatif :
 * un mot de passe dérobé suffisait. Les comptes `editor` ne sont pas
 * concernés — ils publient, ils ne gèrent ni les comptes ni la configuration.
 *
 * La page de réglage du second facteur, `/user/profile`, vit hors du
 * back-office : la redirection ne peut donc pas tourner en rond.
 */
class EnsureAdminsUseTwoFactor
{
    public function handle(Request $request, Closure $next): Response
    {
        if (self::blocks($request)) {
            return redirect()
                ->route('profile.show')
                ->with(
                    'flash',
                    "L'administration demande un second facteur. Activez-le ci-dessous, puis revenez.",
                );
        }

        return $next($request);
    }

    public static function blocks(Request $request): bool
    {
        $user = $request->user();

        return config('admin.require_two_factor_for_admins', true)
            && $user !== null
            && $user->isAdmin()
            && $user->two_factor_confirmed_at === null;
    }
}
