<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Database\Eloquent\Model;

/**
 * Remplace les tirets longs (—, –) par le tiret court du clavier.
 *
 * L'administration le fait déjà au collage (resources/js/tirets.js, mêmes
 * règles) ; ici, c'est la garantie à l'enregistrement.
 */
final class ShortDash
{
    private const LONG = '(?:[\x{2012}-\x{2015}]|&(?:mdash|ndash|#821[0-3]);)';

    /** Une adresse web est laissée telle quelle : la modifier casserait le lien. */
    private const ADRESSE = 'https?://[^\s"<>)\x{2014}]+(*SKIP)(*FAIL)|';

    /** Colonnes qui ne sont pas du texte à lire. */
    private const IGNOREES = ['slug', 'image', 'cover_image', 'photo', 'path', 'cta_url', 'socials'];

    public static function clean(string $texte): string
    {
        return (string) preg_replace(
            [
                // « mot—mot » : collé, le tiret court ferait un mot composé.
                '~'.self::ADRESSE.'(?<=[^\s\d])(?:\x{2014}|&mdash;|&#8212;)(?=[^\s.,;:!?)])|(?<=\d)(?:\x{2014}|&mdash;|&#8212;)(?=[^\s\d.,;:!?)])~u',
                '~'.self::ADRESSE.self::LONG.'~u',
            ],
            [' - ', '-'],
            $texte,
        );
    }

    public static function cleanModel(Model $model): void
    {
        foreach (array_diff(array_keys($model->getAttributes()), self::IGNOREES) as $colonne) {
            $avant = $model->getAttributeValue($colonne);

            if (! is_string($avant) && ! is_array($avant)) {
                continue;
            }

            $apres = self::cleanValue($avant);

            if ($apres !== $avant) {
                $model->setAttribute($colonne, $apres);
            }
        }
    }

    private static function cleanValue(mixed $valeur): mixed
    {
        return match (true) {
            is_string($valeur) => self::clean($valeur),
            is_array($valeur) => array_map(self::cleanValue(...), $valeur),
            default => $valeur,
        };
    }
}
