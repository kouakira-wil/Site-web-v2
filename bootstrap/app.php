<?php

use App\Http\Middleware\EnsureAdminsUseTwoFactor;
use App\Http\Middleware\EnsureUserIsStaff;
use App\Http\Middleware\RestrictBackOfficeToKnownIps;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(SecurityHeaders::class);

        // Un en-tête Host falsifié détournerait le lien de réinitialisation
        // du mot de passe : seuls APP_URL et ses sous-domaines sont admis.
        $middleware->trustHosts();

        $middleware->alias([
            'staff' => EnsureUserIsStaff::class,
            'admin.2fa' => EnsureAdminsUseTwoFactor::class,
            'admin.ip' => RestrictBackOfficeToKnownIps::class,
        ]);

        /*
         * Laravel reordonne les intergiciels selon une liste de priorite ou
         * figure l'authentification. Sans cette ligne, `auth` passait avant
         * le filtre d'adresse, et une adresse refusee recevait une
         * redirection vers la connexion plutot qu'un 404 : de quoi deduire
         * que le chemin existe.
         */
        $middleware->prependToPriorityList(
            AuthenticatesRequests::class,
            RestrictBackOfficeToKnownIps::class,
        );

        /*
         * Ou l'on renvoie un visiteur non connecte.
         *
         * Par defaut, Laravel le redirige vers `route('login')` : l'en-tete
         * `Location` livrait donc le chemin du back-office a quiconque
         * demandait /dashboard ou /user/profile. On ne montre le formulaire
         * qu'a qui connaissait deja le chemin ; les autres rentrent chez eux.
         */
        $middleware->redirectGuestsTo(function (Request $request): string {
            $chemin = config('admin.path');

            return $request->is($chemin) || $request->is($chemin.'/*')
                ? route('login')
                : '/';
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
