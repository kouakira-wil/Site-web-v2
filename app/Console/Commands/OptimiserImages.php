<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\PageHeader;
use App\Models\Post;
use App\Models\PostImage;
use App\Models\Project;
use App\Models\ProjectImage;
use App\Models\TeamMember;
use App\Models\Testimonial;
use App\Support\OptimizedImage;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/**
 * Convertit en WebP les images déjà envoyées par le back-office, puis fait
 * pointer la base vers les nouveaux fichiers. Les originaux restent sur le
 * disque : rien n'est perdu si une conversion déçoit.
 *
 *     php artisan images:optimiser --dry-run   # liste sans rien changer
 *     php artisan images:optimiser
 */
final class OptimiserImages extends Command
{
    protected $signature = 'images:optimiser {--dry-run : Afficher ce qui serait converti, sans rien modifier}';

    protected $description = 'Convertit en WebP les images déjà téléversées et met la base à jour';

    private int $converties = 0;

    private int $avant = 0;

    private int $apres = 0;

    public function handle(): int
    {
        /** @var array<class-string<Model>, array{0: list<string>, 1: int}> $cibles */
        $cibles = [
            PageHeader::class => [['image', 'image_secondary'], OptimizedImage::MAX_WIDTH],
            Post::class => [['cover_image'], OptimizedImage::MAX_WIDTH],
            PostImage::class => [['path'], OptimizedImage::MAX_WIDTH],
            Project::class => [['cover_image'], OptimizedImage::MAX_WIDTH],
            ProjectImage::class => [['path'], OptimizedImage::MAX_WIDTH],
            TeamMember::class => [['photo'], 800],
            Testimonial::class => [['photo'], 800],
        ];

        foreach ($cibles as $classe => [$colonnes, $largeur]) {
            $classe::query()->each(function (Model $modele) use ($colonnes, $largeur): void {
                foreach ($colonnes as $colonne) {
                    $chemin = $modele->getAttribute($colonne);

                    if (is_string($chemin) && $chemin !== '') {
                        $nouveau = $this->convertir($chemin, $largeur);

                        if ($nouveau !== null) {
                            $modele->setAttribute($colonne, $nouveau);
                        }
                    }
                }

                if ($modele instanceof Project) {
                    $modele->learning_blocks = $this->blocs($modele->learning_blocks);
                }

                $this->enregistrer($modele);
            });
        }

        $this->newLine();
        $this->info(sprintf(
            '%d image(s) %s : %s → %s.',
            $this->converties,
            $this->option('dry-run') ? 'à convertir' : 'converties',
            $this->taille($this->avant),
            $this->option('dry-run') ? '?' : $this->taille($this->apres),
        ));

        if (! $this->option('dry-run') && $this->converties > 0) {
            $this->line('Videz le cache pour que le site affiche les nouvelles images : php artisan cache:clear');
        }

        return self::SUCCESS;
    }

    /**
     * @param  array<int, array<string, mixed>>|null  $blocs
     * @return array<int, array<string, mixed>>|null
     */
    private function blocs(?array $blocs): ?array
    {
        if ($blocs === null) {
            return null;
        }

        return array_map(function (array $bloc): array {
            $chemin = $bloc['image'] ?? null;

            if (! is_string($chemin) || $chemin === '') {
                return $bloc;
            }

            $nouveau = $this->convertir($chemin, OptimizedImage::MAX_WIDTH);

            return $nouveau === null ? $bloc : [...$bloc, 'image' => $nouveau];
        }, $blocs);
    }

    private function convertir(string $chemin, int $largeur): ?string
    {
        $disque = Storage::disk('public');

        if (str_ends_with(strtolower($chemin), '.webp') || ! $disque->exists($chemin)) {
            return null;
        }

        $taille = (int) $disque->size($chemin);

        if ($this->option('dry-run')) {
            $this->converties++;
            $this->avant += $taille;
            $this->line("  {$chemin} (".$this->taille($taille).')');

            return null;
        }

        $nouveau = OptimizedImage::convertStored($chemin, $largeur);

        if ($nouveau === null) {
            $this->warn("  ignorée : {$chemin}");

            return null;
        }

        $nouvelleTaille = (int) $disque->size($nouveau);
        $this->converties++;
        $this->avant += $taille;
        $this->apres += $nouvelleTaille;
        $this->line("  {$chemin} : ".$this->taille($taille).' → '.$this->taille($nouvelleTaille));

        return $nouveau;
    }

    private function enregistrer(Model $modele): void
    {
        if ($this->option('dry-run') || ! $modele->isDirty()) {
            return;
        }

        // Ni date de modification ni événements : le contenu n'a pas changé.
        $modele->timestamps = false;
        $modele->saveQuietly();
    }

    private function taille(int $octets): string
    {
        return $octets >= 1_048_576
            ? round($octets / 1_048_576, 1).' Mo'
            : round($octets / 1024).' Ko';
    }
}
