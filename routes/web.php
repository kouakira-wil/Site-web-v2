<?php

declare(strict_types=1);

use App\Http\Controllers\AboutController;
use App\Http\Controllers\AdmissionController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\NewsletterController;
use App\Http\Controllers\PostController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\TeamController;
use App\Http\Middleware\CachePublicPage;
use App\Livewire\Admin\AdminSearch;
use App\Livewire\Admin\Dashboard;
use App\Livewire\Admin\Messages\MessageIndex;
use App\Livewire\Admin\Newsletter\SubscriberIndex;
use App\Livewire\Admin\Pages\PageHeaderForm;
use App\Livewire\Admin\Pages\PageHeaderIndex;
use App\Livewire\Admin\Posts\PostForm;
use App\Livewire\Admin\Posts\PostIndex;
use App\Livewire\Admin\Projects\ProjectForm;
use App\Livewire\Admin\Projects\ProjectIndex;
use App\Livewire\Admin\Tags\TagIndex;
use App\Livewire\Admin\Team\TeamForm;
use App\Livewire\Admin\Team\TeamIndex;
use App\Livewire\Admin\Testimonials\TestimonialForm;
use App\Livewire\Admin\Testimonials\TestimonialIndex;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public site
|--------------------------------------------------------------------------
*/

/*
 * Pages publiques en lecture : HTML gardé en cache (CachePublicPage),
 * refait dès qu'un contenu change dans le back-office.
 */
Route::middleware(CachePublicPage::class)->group(function (): void {
    Route::get('/', HomeController::class)->name('home');

    Route::get('/l-ecole', AboutController::class)->name('about');

    Route::get('/filieres', [ProjectController::class, 'index'])->name('projects.index');
    /*
     * Une page par cycle : /filieres/cap, /filieres/cycle-licence...
     * Le pluriel est déjà pris par la liste complète, le singulier par la fiche.
     */
    Route::get('/filieres/{cycle:slug}', [ProjectController::class, 'cycle'])->name('projects.cycle');

    Route::get('/filiere/{project:slug}', [ProjectController::class, 'show'])->name('projects.show');

    Route::get('/journal', [PostController::class, 'index'])->name('posts.index');
    Route::get('/journal/etiquette/{tag:slug}', [PostController::class, 'tag'])->name('posts.tag');
    Route::get('/journal/{post:slug}', [PostController::class, 'show'])->name('posts.show');

    Route::get('/admission', AdmissionController::class)->name('admission');

    /*
     * La page Équipe a cédé sa place à Admission. La redirection permanente garde
     * les liens déjà partagés : les fiches des membres, elles, restent en ligne,
     * la recherche y renvoie encore.
     */
    Route::permanentRedirect('/equipe', '/admission')->name('team');
    Route::get('/equipe/{member:slug}', [TeamController::class, 'show'])->name('team.show');

    Route::get('/contact', [ContactController::class, 'show'])->name('contact');
});

Route::get('/recherche', SearchController::class)->name('search');
Route::post('/contact', [ContactController::class, 'store'])
    ->middleware('throttle:6,1')
    ->name('contact.store');

Route::post('/newsletter', [NewsletterController::class, 'store'])
    ->middleware('throttle:6,1')
    ->name('newsletter.store');

/*
|--------------------------------------------------------------------------
| Back office
|--------------------------------------------------------------------------
*/

/*
 * L'ordre des intergiciels compte. Le filtre d'adresse IP passe avant
 * l'authentification : une adresse refusee recoit un 404 sans que le
 * formulaire de connexion ne soit seulement construit.
 */
Route::middleware([
    'admin.ip',
    'auth:sanctum',
    config('jetstream.auth_session'),
    'staff',
    'admin.2fa',
])->prefix(config('admin.path'))->name('admin.')->group(function (): void {
    Route::get('/', Dashboard::class)->name('dashboard');

    Route::get('/projets', ProjectIndex::class)->name('projects.index');
    Route::get('/projets/nouveau', ProjectForm::class)->name('projects.create');
    Route::get('/projets/{project}/edition', ProjectForm::class)->name('projects.edit');

    Route::get('/articles', PostIndex::class)->name('posts.index');
    Route::get('/articles/etiquettes', TagIndex::class)->name('posts.tags');
    Route::get('/articles/nouveau', PostForm::class)->name('posts.create');
    Route::get('/articles/{post}/edition', PostForm::class)->name('posts.edit');

    Route::get('/equipe', TeamIndex::class)->name('team.index');
    Route::get('/equipe/nouveau', TeamForm::class)->name('team.create');
    Route::get('/equipe/{member}/edition', TeamForm::class)->name('team.edit');

    Route::get('/temoignages', TestimonialIndex::class)->name('testimonials.index');
    Route::get('/temoignages/nouveau', TestimonialForm::class)->name('testimonials.create');
    Route::get('/temoignages/{testimonial}/edition', TestimonialForm::class)->name('testimonials.edit');

    Route::get('/textes', PageHeaderIndex::class)->name('pages.index');
    Route::get('/textes/{header}/edition', PageHeaderForm::class)->name('pages.edit');

    Route::get('/recherche', AdminSearch::class)->name('search');

    Route::get('/messages', MessageIndex::class)->name('messages.index');
    Route::get('/lettre-information', SubscriberIndex::class)->name('newsletter.index');
});

/*
 * Jetstream pointe ses liens « tableau de bord » vers cette route.
 *
 * Elle ne peut pas rester une redirection publique : l'en-tete `Location`
 * livrerait le chemin du back-office a qui demanderait simplement
 * /dashboard. Elle n'est donc servie qu'aux comptes qui y ont deja acces.
 */
Route::get('/dashboard', fn () => redirect()->route('admin.dashboard'))
    ->middleware(['auth:sanctum', config('jetstream.auth_session'), 'staff'])
    ->name('dashboard');
