<?php

namespace App\Providers;

use App\Http\Middleware\CachePublicPage;
use App\Http\Middleware\EnsureAdminsUseTwoFactor;
use App\Http\Middleware\EnsureUserIsStaff;
use App\Http\Middleware\RestrictBackOfficeToKnownIps;
use App\Listeners\LogAuthenticationActivity;
use App\Models\Category;
use App\Models\Cycle;
use App\Models\PageHeader;
use App\Models\Post;
use App\Models\PostImage;
use App\Models\Project;
use App\Models\ProjectImage;
use App\Models\Tag;
use App\Models\TeamMember;
use App\Models\Testimonial;
use App\Support\ShortDash;
use App\View\Components\Site\FilieresMenu;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    /** Contenus du site, saisis dans le back-office. */
    private const CONTENT_MODELS = [
        Category::class, Cycle::class, PageHeader::class, Post::class, PostImage::class,
        Project::class, ProjectImage::class, Tag::class, TeamMember::class, Testimonial::class,
    ];

    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        URL::forceHttps($this->app->isProduction());
        $this->requireStrongPasswords();
        $this->recheckAccessOnEveryLivewireAction();
        $this->forgetMenuCacheOnContentChange();
        $this->forgetPageCacheOnContentChange();
        $this->shortenDashesOnSave();
        $this->logAuthenticationActivity();
    }

    /**
     * Douze caractères au moins et, en production, un mot de passe absent
     * des fuites connues (seul un fragment de son empreinte est transmis).
     */
    private function requireStrongPasswords(): void
    {
        Password::defaults(fn (): Password => $this->app->isProduction()
            ? Password::min(12)->uncompromised()
            : Password::min(12));
    }

    /**
     * Livewire ne rejoue sur ses actions que les intergiciels qu'il connaît.
     *
     * Sans ceci, un compte privé de ses droits gardait la main tant que sa
     * page restait ouverte : adresse IP, rôle et second facteur n'étaient
     * vérifiés qu'au chargement.
     */
    private function recheckAccessOnEveryLivewireAction(): void
    {
        Livewire::addPersistentMiddleware([
            RestrictBackOfficeToKnownIps::class,
            EnsureUserIsStaff::class,
            EnsureAdminsUseTwoFactor::class,
        ]);
    }

    /**
     * Tient le journal des entrees dans l'administration.
     */
    private function logAuthenticationActivity(): void
    {
        Event::listen(Login::class, [LogAuthenticationActivity::class, 'connexionReussie']);
        Event::listen(Failed::class, [LogAuthenticationActivity::class, 'connexionEchouee']);
        Event::listen(Lockout::class, [LogAuthenticationActivity::class, 'tropDeTentatives']);
        Event::listen(Logout::class, [LogAuthenticationActivity::class, 'deconnexion']);
    }

    /**
     * Keeps the header mega-menu in step with the content.
     *
     * The menu is rendered on every page, so its query is cached indefinitely;
     * without this the back office could publish a filière and never see it
     * appear in the navigation.
     */
    private function forgetMenuCacheOnContentChange(): void
    {
        $forget = static fn (Model $model) => Cache::forget(FilieresMenu::CACHE_KEY);

        foreach ([Project::class, Cycle::class] as $class) {
            $class::saved($forget);
            $class::deleted($forget);
        }
    }

    /** Les tirets longs d'un texte collé ne sont jamais enregistrés. */
    private function shortenDashesOnSave(): void
    {
        foreach (self::CONTENT_MODELS as $class) {
            $class::saving(static function (Model $model): void {
                ShortDash::cleanModel($model);
            });
        }
    }

    /**
     * Le cache des pages publiques (CachePublicPage) est refait dès qu'un
     * contenu affiché sur le site est enregistré ou supprimé.
     */
    private function forgetPageCacheOnContentChange(): void
    {
        $invalidate = static fn () => CachePublicPage::invalidate();

        foreach (self::CONTENT_MODELS as $class) {
            $class::saved($invalidate);
            $class::deleted($invalidate);
        }
    }
}
