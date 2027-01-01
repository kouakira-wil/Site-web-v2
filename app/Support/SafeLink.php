<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Règle des liens saisis dans le back-office puis affichés sur le site.
 *
 * Blade échappe le HTML mais pas le protocole : sans cette règle, un lien
 * « javascript:… » s'exécuterait au clic d'un visiteur. Sont admis les
 * chemins du site, les ancres, http(s), mailto et tel.
 */
final class SafeLink
{
    public const RULE = 'regex:~\A(?:https?://|/(?![/\x5c])|#|mailto:|tel:)[^\s]*\z~i';
}
