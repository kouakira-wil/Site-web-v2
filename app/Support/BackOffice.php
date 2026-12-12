<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Le chemin sous lequel vit le back-office.
 *
 * Deux fichiers de configuration en ont besoin — `admin.php` pour les routes
 * d'administration, `fortify.php` pour les pages de connexion — et ils sont
 * lus avant que `config()` ne réponde. Les faire passer par cette classe
 * évite d'écrire deux fois la valeur de repli : si les deux se désaccordaient,
 * la page de connexion se détacherait du back-office qu'elle ouvre.
 */
final class BackOffice
{
    /**
     * Valeur de repli, si `ADMIN_PATH` est absent du `.env`.
     *
     * Tirée au sort plutôt que fixée à « admin » : un dépôt cloné sans son
     * `.env` ne doit pas exposer l'adresse habituelle que les robots testent.
     */
    public const CHEMIN_PAR_DEFAUT = '2g98-zcts-embq';

    public static function chemin(): string
    {
        $chemin = trim((string) env('ADMIN_PATH', self::CHEMIN_PAR_DEFAUT), '/');

        return $chemin !== '' ? $chemin : self::CHEMIN_PAR_DEFAUT;
    }
}
