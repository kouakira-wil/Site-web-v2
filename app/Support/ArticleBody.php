<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\HtmlString;

/**
 * Met en page le texte d'une actualité.
 *
 * Les rédacteurs écrivent souvent un intertitre en gras seul sur sa ligne et
 * des listes avec « • ». Markdown n'y voit qu'un paragraphe continu : on rend
 * ici ce que l'auteur a voulu, sans modifier le texte enregistré.
 */
final class ArticleBody
{
    private const PUCE = '/^\s*[•●▪◦]\s*(?=\S)/u';

    private const LIGNE_EN_GRAS = '/^\s*\*\*[^*]+\*\*\s*$/u';

    /** Liste, citation, titre, tableau, code ou ligne en retrait : syntaxe Markdown à ne pas séparer. */
    private const LIGNE_MARKDOWN = '/^(\s|[-*+]\s|\d+[.)]\s|[>#|`~=]|-{3})/u';

    /** Dernier paragraphe : tout en gras ou en italique, ou une courte devise qui commence par ESCAT. */
    private const SIGNATURE = '#<p>(?:<(?:strong|em)>){1,2}([^<]+)(?:</(?:strong|em)>){1,2}</p>$|<p>(ESCAT[^<]{0,150})</p>$#u';

    /** « Nom (filière) » dans une liste : même graisse dans tous les articles. */
    private const NOM_EN_GRAS = '#<li><strong>([^<]+)</strong>(\s*\([^<)]+\))</li>#u';

    private const PARAGRAPHE_EN_GRAS = '#<p><strong>([^<]+)</strong></p>#u';

    public static function toHtml(?string $markdown): HtmlString
    {
        $html = trim((string) Markdown::toHtml(self::structurer(self::insecables((string) $markdown))));

        return new HtmlString(self::unifier($html));
    }

    /** Espaces insécables du français : « : » ou « ? » ne passent jamais seuls à la ligne. */
    public static function insecables(string $texte): string
    {
        return (string) preg_replace(['/(?<=\S) (?=[:;?»]|!(?!\[))/u', '/« /u'], ["\u{00A0}", "«\u{00A0}"], $texte);
    }

    /** Isole les intertitres, sépare les paragraphes et transforme les « • » en vraies puces. */
    private static function structurer(string $markdown): string
    {
        $lignes = [];
        $precedente = 'markdown';

        foreach (preg_split('/\R/u', $markdown) ?: [] as $ligne) {
            $nature = match (true) {
                preg_match(self::PUCE, $ligne) === 1 => 'puce',
                preg_match(self::LIGNE_EN_GRAS, $ligne) === 1 => 'intertitre',
                preg_match(self::LIGNE_MARKDOWN, $ligne) === 1, $ligne === '' => 'markdown',
                default => 'texte',
            };

            if (self::commenceUnBloc($nature, $precedente, (string) end($lignes))) {
                $lignes[] = '';
            }

            $lignes[] = match ($nature) {
                'puce' => preg_replace(self::PUCE, '- ', $ligne),
                'intertitre' => trim($ligne),
                default => $ligne,
            };
            $precedente = $nature;
        }

        return implode("\n", $lignes);
    }

    private static function commenceUnBloc(string $nature, string $precedente, string $lignePrecedente): bool
    {
        // Deux espaces ou un antislash en fin de ligne : retour voulu dans le même paragraphe.
        if ($nature === 'markdown' || preg_match('/(  |\\\\)$/', $lignePrecedente) === 1) {
            return false;
        }

        return match ($precedente) {
            'markdown' => $nature !== 'texte',
            'puce' => $nature !== 'puce',
            default => true,
        };
    }

    /** Un paragraphe entièrement en gras est un intertitre, ou la signature s'il clôt le texte. */
    private static function unifier(string $html): string
    {
        $html = (string) preg_replace(
            self::SIGNATURE,
            '<p class="article-texte__signature">$1$2</p>',
            $html,
        );

        return (string) preg_replace(
            [self::NOM_EN_GRAS, self::PARAGRAPHE_EN_GRAS],
            ['<li>$1$2</li>', '<h2>$1</h2>'],
            $html,
        );
    }
}
