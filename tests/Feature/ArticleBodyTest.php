<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Support\ArticleBody;
use Tests\TestCase;

/** Le texte saisi à la main garde ses intertitres, ses listes et ses retours à la ligne. */
final class ArticleBodyTest extends TestCase
{
    public function test_a_bold_line_becomes_a_heading_even_when_text_follows_directly(): void
    {
        $html = (string) ArticleBody::toHtml("**Un vrai besoin**\nChaque année.\nEncore.");

        $this->assertSame("<h2>Un vrai besoin</h2>\n<p>Chaque année.</p>\n<p>Encore.</p>", $html);
    }

    public function test_a_wanted_line_break_stays_in_the_paragraph(): void
    {
        $this->assertSame("<p>Un<br />\nDeux</p>", (string) ArticleBody::toHtml("Un  \nDeux"));
    }

    public function test_punctuation_never_starts_a_line(): void
    {
        $this->assertSame("<p>2026\u{00A0}: «\u{00A0}oui\u{00A0}»</p>", (string) ArticleBody::toHtml('2026 : « oui »'));
    }

    public function test_typed_bullets_become_a_real_list(): void
    {
        $html = (string) ArticleBody::toHtml("**Les candidats**\n• Un\n• Deux\nTous deux en CBF.");

        $this->assertSame(
            "<h2>Les candidats</h2>\n<ul>\n<li>Un</li>\n<li>Deux</li>\n</ul>\n<p>Tous deux en CBF.</p>",
            $html,
        );
    }

    public function test_a_closing_bold_line_is_a_signature_not_a_heading(): void
    {
        $html = (string) ArticleBody::toHtml("Texte avec **gras** dedans.\n\n**ESCAT : une référence.**");

        $this->assertStringContainsString('<strong>gras</strong>', $html);
        $this->assertStringEndsWith("<p class=\"article-texte__signature\">ESCAT\u{00A0}: une référence.</p>", $html);
    }

    public function test_every_way_of_writing_the_closing_line_gives_the_same_signature(): void
    {
        foreach (['**ESCAT, demain.**', '*ESCAT, demain.*', '***ESCAT, demain.***', 'ESCAT, demain.'] as $fin) {
            $this->assertSame(
                "<p>Texte.</p>\n<p class=\"article-texte__signature\">ESCAT, demain.</p>",
                (string) ArticleBody::toHtml("Texte.\n\n".$fin),
            );
        }
    }

    public function test_names_weigh_the_same_in_every_list(): void
    {
        $this->assertSame((string) ArticleBody::toHtml('• Un Nom (CBF3)'), (string) ArticleBody::toHtml('- **Un Nom** (CBF3)'));
    }

    public function test_a_bold_line_ending_with_a_forced_break_is_still_a_heading(): void
    {
        $this->assertSame("<h2>Titre</h2>\n<p>Suite.</p>", (string) ArticleBody::toHtml("**Titre**  \nSuite."));
    }

    public function test_lists_from_the_editor_are_left_alone_and_raw_html_is_removed(): void
    {
        $html = (string) ArticleBody::toHtml("- a\n  - b\n- c\n\n1. x\n2. y\n\n> cite\n\n<script>alert(1)</script>");

        $this->assertSame(5, substr_count($html, '<li>'));
        $this->assertStringNotContainsString('<script', $html);
        $this->assertSame('', (string) ArticleBody::toHtml(null));
    }
}
