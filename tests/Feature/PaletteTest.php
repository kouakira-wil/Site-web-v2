<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Palette du site public.
 *
 * Le site n'a plus qu'un thème, le clair. Ces tests tiennent deux choses :
 * le contrat de la palette — les jetons `--escat-*` de brand.css, dont une
 * faute silencieuse suffit à faire retomber une couleur sur l'héritage — et
 * l'absence de tout reste du mode sombre, interrupteur compris.
 *
 * Ils remplacent DarkModeTest, retiré avec la fonctionnalité.
 */
class PaletteTest extends TestCase
{
    use RefreshDatabase;

    private function feuille(): string
    {
        return (string) file_get_contents(resource_path('css/brand.css'));
    }

    public function test_no_token_refers_to_itself(): void
    {
        /*
         * `--escat-bordure: var(--escat-bordure)` est accepté par l'analyseur
         * mais rend la variable invalide : la propriété retombe alors sur
         * l'héritage, sans rien signaler. Cinq blocs sont passés au gris des
         * titres de cette façon.
         */
        preg_match_all('/^\s*(--escat-[a-z0-9-]+)\s*:\s*var\(\s*\1\s*\)/m', $this->feuille(), $boucles);

        $this->assertSame([], $boucles[1]);
    }

    public function test_every_token_used_is_defined(): void
    {
        preg_match_all('/var\(\s*(--escat-[a-z0-9-]+)/', $this->feuille(), $employes);
        preg_match_all('/^\s*(--escat-[a-z0-9-]+)\s*:/m', $this->feuille(), $definis);

        $this->assertSame([], array_values(array_unique(array_diff($employes[1], $definis[1]))));
    }

    public function test_the_banner_of_the_inner_pages_keeps_its_own_tone(): void
    {
        /*
         * Le gabarit le peint avec `--sd3-ink`, qui sert aussi d'encre aux
         * titres, et que main.css ne définit que dans `.sd3-page` : ailleurs,
         * c'était la valeur de repli qui s'appliquait.
         */
        $this->assertMatchesRegularExpression(
            '/\.sd3-hero__stage\s*\{[^}]*background:\s*var\(--escat-scene\)/',
            $this->feuille(),
        );
    }

    public function test_the_stylesheet_holds_no_dark_theme_rule(): void
    {
        $this->assertStringNotContainsString('data-bs-theme=dark', $this->feuille());
        $this->assertStringNotContainsString('color-scheme: dark', $this->feuille());
    }

    public function test_the_page_carries_no_theme_switch(): void
    {
        $contenu = $this->get('/')->assertOk()->getContent();

        // L'interrupteur du gabarit, et le script qui lisait son choix.
        $this->assertStringNotContainsString('dark-light-switcher', $contenu);
        $this->assertStringNotContainsString('dark-light-mode', $contenu);
        $this->assertStringNotContainsString('color-modes.js', $contenu);
        $this->assertStringNotContainsString("localStorage.getItem('theme')", $contenu);
    }

    public function test_the_page_states_the_light_theme(): void
    {
        /*
         * Sans attribut, main.css rend déjà le thème clair : il n'a aucune
         * règle en `[data-bs-theme=light]`. L'écrire tout de même ferme la
         * porte à un navigateur qui aurait gardé `theme=dark` en mémoire.
         */
        $this->assertStringContainsString('data-bs-theme="light"', $this->get('/')->assertOk()->getContent());
    }

    /**
     * @return array<string, array{string}>
     */
    public static function pagesAvecLogos(): array
    {
        return [
            'accueil' => ['/'],
            'l’école' => ['/l-ecole'],
        ];
    }

    #[DataProvider('pagesAvecLogos')]
    public function test_no_logo_still_carries_the_dark_mode_hook(string $url): void
    {
        /*
         * `dark-mode-invert` retournait l'image en négatif, et main.css ne
         * l'emploie que sous `[data-bs-theme=dark]` : sans le mode sombre,
         * c'est un nom mort sur les logos de l'en-tête et des partenaires.
         */
        $this->assertStringNotContainsString(
            'dark-mode-invert',
            $this->get($url)->assertOk()->getContent(),
        );
    }
}
