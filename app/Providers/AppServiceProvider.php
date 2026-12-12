<?php

namespace App\Providers;

use App\Listeners\LogAuthenticationActivity;
use App\Models\Cycle;
use App\Models\Project;
use App\View\Components\Site\FilieresMenu;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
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
        $this->forgetMenuCacheOnContentChange();
        $this->logAuthenticationActivity();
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
}
