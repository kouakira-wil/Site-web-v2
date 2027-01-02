<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Livewire\Admin\Posts\PostForm;
use App\Models\PageHeader;
use App\Models\Post;
use App\Models\User;
use App\Support\ShortDash;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Un texte collé avec des tirets longs est enregistré avec le tiret court. */
final class ShortDashOnSaveTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<int, array{string, string}> */
    public static function textes(): array
    {
        return [
            ['Un projet — utile — pour tous', 'Un projet - utile - pour tous'],
            ['Un projet—utile', 'Un projet - utile'],
            ['8h – 16h, 2024–2026', '8h - 16h, 2024-2026'],
            ['2024—2026', '2024-2026'],
            ['Brazzaville–Pointe-Noire', 'Brazzaville-Pointe-Noire'],
            ['Fini —.', 'Fini -.'],
            ['a &mdash; b &ndash; c', 'a - b - c'],
            ['[lien](https://exemple.org/a–b) – suite', '[lien](https://exemple.org/a–b) - suite'],
            ['Peut-être déjà court - oui', 'Peut-être déjà court - oui'],
        ];
    }

    #[DataProvider('textes')]
    public function test_long_dashes_become_short(string $avant, string $apres): void
    {
        $this->assertSame($apres, ShortDash::clean($avant));
    }

    public function test_an_article_is_cleaned_when_saved_from_the_back_office(): void
    {
        $this->actingAs(User::factory()->create(['role' => User::ROLE_ADMIN]));

        Livewire::test(PostForm::class)
            ->set('title', 'Soutenances — session 2026')->set('excerpt', 'Huit jurys – deux jours')
            ->set('body', "**Un résultat** — remarquable.\n\n- un point")
            ->call('save')->assertHasNoErrors();

        $post = Post::query()->sole();
        $this->assertSame(
            ['Soutenances - session 2026', 'Huit jurys - deux jours', "**Un résultat** - remarquable.\n\n- un point"],
            [$post->title, $post->excerpt, $post->body],
        );
    }

    public function test_lists_of_texts_are_cleaned_too(): void
    {
        $entete = PageHeader::query()->create(['key' => 'essai', 'label' => 'Essai', 'title' => 'Titre', 'tags' => ['BAC — 3', 'CAP']]);

        $this->assertSame(['BAC - 3', 'CAP'], $entete->fresh()->tags);
    }
}
