<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Models\ContactMessage;
use App\Models\NewsletterSubscriber;
use App\Models\Post;
use App\Models\Project;
use App\Models\TeamMember;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.admin')]
#[Title('Vue d’ensemble')]
class Dashboard extends Component
{
    private const MOIS_HISTORIQUE = 12;

    /**
     * Variation en pourcentage entre le mois en cours et le précédent.
     *
     * Renvoie `null` quand le mois précédent est vide : une progression
     * « infinie » n'aurait aucun sens, mieux vaut ne rien afficher.
     */
    private function variationMensuelle(Builder $requete, string $colonne = 'created_at'): ?float
    {
        $debutMois = CarbonImmutable::now()->startOfMonth();
        $debutMoisPrecedent = $debutMois->subMonth();

        $ceMois = (clone $requete)->whereBetween($colonne, [$debutMois, CarbonImmutable::now()])->count();
        $moisPrecedent = (clone $requete)->whereBetween($colonne, [$debutMoisPrecedent, $debutMois])->count();

        if ($moisPrecedent === 0) {
            return null;
        }

        return round((($ceMois - $moisPrecedent) / $moisPrecedent) * 100, 2);
    }

    /**
     * Publications et messages reçus par mois sur l'année écoulée.
     *
     * @return array<int, array{mois: string, actualites: int, filieres: int, messages: int}>
     */
    private function historique(): array
    {
        $depuis = CarbonImmutable::now()->startOfMonth()->subMonths(self::MOIS_HISTORIQUE - 1);

        $parMois = function (string $modele, string $colonne = 'published_at') use ($depuis): Collection {
            return $modele::query()
                // Un brouillon daté n'est pas une publication.
                ->when($colonne === 'published_at', fn (Builder $query) => $query->where('status', 'published'))
                ->whereNotNull($colonne)
                ->where($colonne, '>=', $depuis)
                ->get([$colonne])
                ->groupBy(fn ($ligne): string => $ligne->{$colonne}->format('Y-m'))
                ->map(fn (Collection $groupe): int => $groupe->count());
        };

        $actualites = $parMois(Post::class);
        $filieres = $parMois(Project::class);
        $messages = $parMois(ContactMessage::class, 'created_at');

        $lignes = [];

        for ($i = 0; $i < self::MOIS_HISTORIQUE; $i++) {
            $mois = $depuis->addMonths($i);
            $cle = $mois->format('Y-m');

            $lignes[] = [
                'mois' => $mois->translatedFormat('M'),
                'actualites' => $actualites->get($cle, 0),
                'filieres' => $filieres->get($cle, 0),
                'messages' => $messages->get($cle, 0),
            ];
        }

        return $lignes;
    }

    /**
     * Grille du mois courant, avec le nombre de publications par jour.
     *
     * @return array{mois: string, semaines: array<int, array<int, array{jour: int|null, date: string|null, aujourdhui: bool, publications: int}>>}
     */
    private function calendrier(): array
    {
        $aujourdhui = CarbonImmutable::today();
        $debut = $aujourdhui->startOfMonth();
        $fin = $aujourdhui->endOfMonth();

        $publications = Post::query()
            ->where('status', Post::STATUS_PUBLISHED)
            ->whereBetween('published_at', [$debut->startOfDay(), $fin->endOfDay()])
            ->get(['published_at'])
            ->groupBy(fn ($ligne): string => $ligne->published_at->toDateString())
            ->map(fn (Collection $groupe): int => $groupe->count());

        // La grille démarre le dimanche, comme la maquette.
        $decalage = (int) $debut->dayOfWeek;

        $cases = array_fill(0, $decalage, ['jour' => null, 'date' => null, 'aujourdhui' => false, 'publications' => 0]);

        for ($jour = 1; $jour <= $fin->day; $jour++) {
            $date = $debut->addDays($jour - 1);

            $cases[] = [
                'jour' => $jour,
                'date' => $date->toDateString(),
                'aujourdhui' => $date->isSameDay($aujourdhui),
                'publications' => $publications->get($date->toDateString(), 0),
            ];
        }

        // Compléter la dernière semaine pour garder une grille régulière.
        while (count($cases) % 7 !== 0) {
            $cases[] = ['jour' => null, 'date' => null, 'aujourdhui' => false, 'publications' => 0];
        }

        return [
            'mois' => $aujourdhui->translatedFormat('F Y'),
            'semaines' => array_chunk($cases, 7),
        ];
    }

    public function render(): View
    {
        $brouillonsFilieres = Project::query()->where('status', Project::STATUS_DRAFT)->count();
        $brouillonsPosts = Post::query()->where('status', Post::STATUS_DRAFT)->count();

        $filieresPubliees = Project::query()->published()->count();
        $actualitesPubliees = Post::query()->published()->count();
        $programmees = Post::query()->where('status', Post::STATUS_PUBLISHED)->where('published_at', '>', now())->count();
        $totalMessages = ContactMessage::query()->count();
        $nonLus = ContactMessage::query()->unread()->count();

        return view('livewire.admin.dashboard', [
            'stats' => [
                [
                    'label' => 'Filières publiées',
                    'value' => $filieresPubliees,
                    'caption' => $brouillonsFilieres.' brouillon'.($brouillonsFilieres > 1 ? 's' : ''),
                    'icon' => 'layers',
                    'trend' => $this->variationMensuelle(Project::query()),
                    'route' => route('admin.projects.index'),
                ],
                [
                    'label' => 'Actualités publiées',
                    'value' => $actualitesPubliees,
                    'caption' => $brouillonsPosts.' brouillon'.($brouillonsPosts > 1 ? 's' : ''),
                    'icon' => 'news',
                    'trend' => $this->variationMensuelle(Post::query()),
                    'route' => route('admin.posts.index'),
                ],
                [
                    'label' => 'Membres actifs',
                    'value' => TeamMember::query()->active()->count(),
                    'caption' => TeamMember::query()->where('is_active', false)->count().' masqué(s)',
                    'icon' => 'users',
                    'trend' => null,
                    'route' => route('admin.team.index'),
                ],
                [
                    'label' => 'Abonnés à la lettre',
                    'value' => NewsletterSubscriber::query()->subscribed()->count(),
                    'caption' => 'Lettre d’information',
                    'icon' => 'bell',
                    'trend' => $this->variationMensuelle(NewsletterSubscriber::query()),
                    'route' => route('admin.newsletter.index'),
                ],
            ],

            'contenus' => [
                'publies' => $filieresPubliees + $actualitesPubliees,
                'brouillons' => $brouillonsFilieres + $brouillonsPosts,
                'programmes' => $programmees,
            ],
            'nonLus' => $nonLus,
            'totalMessages' => $totalMessages,
            'partLue' => $totalMessages > 0 ? (int) round(($totalMessages - $nonLus) / $totalMessages * 100) : 100,
            'variationMessages' => $this->variationMensuelle(ContactMessage::query()),

            'historique' => $this->historique(),
            'calendrier' => $this->calendrier(),

            // Programmées : la date de parution est encore à venir.
            'aVenir' => Post::query()
                ->where('status', Post::STATUS_PUBLISHED)
                ->where('published_at', '>', now())
                ->orderBy('published_at')
                ->take(4)
                ->get(),

            'latestMessages' => ContactMessage::query()->latest()->take(5)->get(),
            'draftProjects' => Project::query()
                ->where('status', Project::STATUS_DRAFT)
                ->latest('updated_at')
                ->take(5)
                ->get(),
        ]);
    }
}
