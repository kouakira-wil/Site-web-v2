<?php

declare(strict_types=1);

use App\Support\BackOffice;

return [

    /*
    |--------------------------------------------------------------------------
    | Chemin du back-office
    |--------------------------------------------------------------------------
    |
    | Les pages d'administration et celles de connexion vivent toutes deux
    | sous ce chemin. Il se règle par `ADMIN_PATH` dans le `.env`, de sorte
    | que l'adresse réelle du site en production ne figure pas dans le dépôt.
    |
    | Changer d'adresse n'est pas une protection : c'est ce qui épargne au
    | formulaire de connexion le balayage permanent des robots. Ce qui protège
    | vraiment, ce sont les deux réglages qui suivent.
    |
    */

    'path' => BackOffice::chemin(),

    /*
    |--------------------------------------------------------------------------
    | Adresses IP autorisées
    |--------------------------------------------------------------------------
    |
    | Liste séparée par des virgules. Tant qu'elle est vide, le filtre est
    | inactif et le back-office reste joignable de partout — c'est voulu : une
    | liste mal renseignée au moment d'une mise en ligne vous enfermerait
    | dehors. Renseignez-la une fois le site en place, et seulement si votre
    | connexion a une adresse stable.
    |
    | Derrière un proxy (Cloudflare, répartiteur de charge), l'adresse vue par
    | PHP est celle du proxy : il faut alors déclarer le proxy comme fiable,
    | sans quoi ce filtre bloque tout le monde ou ne filtre personne.
    |
    */

    'ip_allowlist' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('ADMIN_IP_ALLOWLIST', '')),
    ))),

    /*
    |--------------------------------------------------------------------------
    | Second facteur obligatoire
    |--------------------------------------------------------------------------
    |
    | Les comptes `admin` ne peuvent plus ouvrir le back-office sans avoir
    | confirmé leur application d'authentification. Un mot de passe dérobé ne
    | suffit alors plus. Les comptes `editor` ne sont pas concernés.
    |
    */

    'require_two_factor_for_admins' => (bool) env('ADMIN_REQUIRE_2FA', true),

];
