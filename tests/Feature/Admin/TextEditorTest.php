<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Livewire\Admin\Posts\PostForm;
use App\Livewire\Admin\Projects\ProjectForm;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** La saisie des articles et des filières passe par l'éditeur avec mise en forme. */
final class TextEditorTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_article_form_offers_the_formatting_toolbar(): void
    {
        $this->actingAs(User::factory()->create(['role' => User::ROLE_ADMIN]));

        Livewire::test(PostForm::class)
            ->assertSeeHtml('role="toolbar"')
            ->assertSeeHtml('aria-label="Gras"')
            ->assertSeeHtml('aria-label="Liste à puces"')
            ->assertDontSeeHtml('id="contenu-article"')
            ->assertDontSee('Markdown');
    }

    public function test_the_programme_form_offers_the_formatting_toolbar(): void
    {
        $this->actingAs(User::factory()->create(['role' => User::ROLE_ADMIN]));

        Livewire::test(ProjectForm::class)
            ->assertSeeHtml('role="toolbar"')
            ->assertDontSee('Markdown');
    }

    public function test_formatted_text_is_rendered_and_raw_html_is_removed(): void
    {
        $post = Post::factory()->create([
            'body' => "## Titre\n\nUn mot **fort**\n\n- un\n- deux\n\n<script>alert(1)</script>",
        ]);

        $html = (string) $post->bodyHtml();

        $this->assertStringContainsString('<h2>Titre</h2>', $html);
        $this->assertStringContainsString('<strong>fort</strong>', $html);
        $this->assertStringContainsString('<li>un</li>', $html);
        $this->assertStringNotContainsString('<script', $html);
    }
}
