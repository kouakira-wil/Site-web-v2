<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Post;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Le site n'emploie que le tiret court du clavier, jamais le tiret long. */
final class ShortDashTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, array{string}> */
    public static function pages(): array
    {
        return array_map(fn (string $page): array => [$page], [
            'accueil' => '/', 'école' => '/l-ecole', 'filières' => '/filieres', 'actualités' => '/journal',
            'admission' => '/admission', 'contact' => '/contact', 'recherche' => '/recherche?q=reseau', 'introuvable' => '/absente',
        ]);
    }

    #[DataProvider('pages')]
    public function test_a_public_page_holds_no_long_dash(string $page): void
    {
        $this->seed();
        Post::factory()->create(['title' => 'Le reseau', 'excerpt' => 'Accroche']);

        $this->assertDoesNotMatchRegularExpression('/[–—]|&[mn]dash;/u', (string) $this->get($page)->getContent());
    }

    public function test_the_migration_shortens_the_stored_dashes(): void
    {
        DB::table('page_headers')->insert(['key' => 'essai', 'label' => 'Essai — un', 'eyebrow' => 'Licence – BAC +3', 'title' => 'Titre']);

        (require database_path('migrations/2027_01_02_090000_remplacer_les_tirets_longs.php'))->up();

        $this->assertDatabaseHas('page_headers', ['key' => 'essai', 'label' => 'Essai - un', 'eyebrow' => 'Licence - BAC +3', 'title' => 'Titre']);
    }
}
