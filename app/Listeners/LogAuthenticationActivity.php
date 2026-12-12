<?php

declare(strict_types=1);

namespace App\Listeners;

use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Support\Facades\Log;

/**
 * Tient le journal des entrées et des tentatives.
 *
 * Sans cela, rien ne distingue une nuit calme d'une nuit où quelqu'un a
 * essayé trois mille mots de passe. Le journal part dans `auth.log`, à part
 * des erreurs de l'application, et se conserve quatre-vingt-dix jours.
 *
 * Le mot de passe soumis n'est jamais écrit : seul l'identifiant l'est, et
 * c'est déjà une donnée personnelle — d'où la durée de conservation limitée.
 */
class LogAuthenticationActivity
{
    public function connexionReussie(Login $evenement): void
    {
        Log::channel('auth')->info('Connexion réussie.', [
            'utilisateur' => $evenement->user->getAuthIdentifier(),
            'email' => $evenement->user->email,
            'ip' => request()->ip(),
        ]);
    }

    public function connexionEchouee(Failed $evenement): void
    {
        Log::channel('auth')->warning('Connexion refusée.', [
            // Le compte visé, sans le mot de passe essayé.
            'email' => $evenement->credentials['email'] ?? null,
            'compte_existant' => $evenement->user !== null,
            'ip' => request()->ip(),
        ]);
    }

    public function tropDeTentatives(Lockout $evenement): void
    {
        Log::channel('auth')->error('Trop de tentatives : compte bloqué un instant.', [
            'email' => $evenement->request->input('email'),
            'ip' => $evenement->request->ip(),
        ]);
    }

    public function deconnexion(Logout $evenement): void
    {
        Log::channel('auth')->info('Déconnexion.', [
            'utilisateur' => $evenement->user?->getAuthIdentifier(),
            'ip' => request()->ip(),
        ]);
    }
}
