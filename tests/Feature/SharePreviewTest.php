<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Post;
use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Un lien partagé montre la photo, le titre et l'accroche, pas seulement le logo. */
final class SharePreviewTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    private function photo(string $chemin, int $largeur, int $hauteur): string
    {
        ob_start();
        imagewebp(imagecreatetruecolor($largeur, $hauteur));
        Storage::disk('public')->put($chemin, (string) ob_get_clean());

        return $chemin;
    }

    private function balise(string $page, string $nom): ?string
    {
        preg_match('#<meta (?:property|name)="'.preg_quote($nom, '#').'" content="([^"]*)"#', $page, $trouve);

        return isset($trouve[1]) ? html_entity_decode($trouve[1], ENT_QUOTES) : null;
    }

    public function test_a_shared_article_shows_its_photo_title_and_excerpt(): void
    {
        $post = Post::factory()->create([
            'title' => 'L’ESCAT & "le" réseau',
            'excerpt' => 'Une accroche.',
            'cover_image' => $this->photo('articles/haute.webp', 560, 900),
        ]);

        $page = $this->get(route('posts.show', $post))->assertOk()->getContent();

        $this->assertSame('L’ESCAT & "le" réseau — '.config('app.name'), $this->balise($page, 'og:title'));
        $this->assertSame('Une accroche.', $this->balise($page, 'og:description'));
        $this->assertSame('summary_large_image', $this->balise($page, 'twitter:card'));
        $this->assertStringStartsWith('http', (string) $this->balise($page, 'og:image'));

        $images = Storage::disk('public')->files('partage');
        $this->assertCount(1, $images);
        $infos = getimagesizefromstring(Storage::disk('public')->get($images[0]));
        $this->assertSame([1200, 630, 'image/jpeg'], [$infos[0], $infos[1], $infos['mime']]);
    }

    public function test_without_a_cover_the_first_gallery_photo_is_used(): void
    {
        $post = Post::factory()->create(['cover_image' => null]);
        $post->images()->create(['path' => $this->photo('actualites/galerie/a.webp', 800, 600), 'position' => 1]);

        $this->assertNotNull($this->balise($this->get(route('posts.show', $post))->getContent(), 'og:image'));
    }

    public function test_a_missing_or_broken_photo_never_breaks_the_page(): void
    {
        Storage::disk('public')->put('articles/cassee.webp', 'pas une image');

        foreach (['articles/absente.webp', 'articles/cassee.webp'] as $chemin) {
            $post = Post::factory()->create(['cover_image' => $chemin]);
            $page = $this->get(route('posts.show', $post))->assertOk()->getContent();

            $this->assertNull($this->balise($page, 'og:image'));
        }
    }

    public function test_a_programme_also_shows_its_photo(): void
    {
        $filiere = Project::factory()->create([
            'status' => 'published',
            'published_at' => now()->subDay(),
            'cover_image' => $this->photo('projets/a.webp', 1600, 900),
        ]);

        $this->assertNotNull($this->balise($this->get(route('projects.show', $filiere))->assertOk()->getContent(), 'og:image'));
    }
}
