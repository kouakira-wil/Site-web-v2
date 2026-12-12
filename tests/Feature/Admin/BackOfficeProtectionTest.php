<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Protections de l'entrée du back-office.
 *
 * Quatre verrous, du moins au plus solide :
 *
 *  - l'adresse n'est plus /admin, et la connexion l'a suivie ;
 *  - un filtre d'adresse IP, facultatif ;
 *  - un second facteur exigé des comptes `admin` ;
 *  - le journal, qui ne protège de rien mais dit ce qui s'est passé.
 *
 * Le changement d'adresse n'est pas une protection ; il met le formulaire de
 * connexion hors du balayage des robots. Ces tests le vérifient comme tel.
 */
class BackOfficeProtectionTest extends TestCase
{
    use RefreshDatabase;

    private function chemin(): string
    {
        return config('admin.path');
    }

    // -------------------------------------------------------------- Adresse

    public function test_the_old_admin_address_is_gone(): void
    {
        $this->get('/admin')->assertNotFound();
        $this->get('/admin/articles')->assertNotFound();
    }

    public function test_the_login_page_followed_the_back_office(): void
    {
        // À son ancienne adresse, le formulaire s'offrait à tout balayage.
        $this->get('/login')->assertNotFound();

        $this->get('/'.$this->chemin().'/login')->assertOk();
    }

    public function test_the_password_reset_pages_followed_too(): void
    {
        $this->get('/forgot-password')->assertNotFound();
        $this->get('/'.$this->chemin().'/forgot-password')->assertOk();
    }

    public function test_the_dashboard_shortcut_does_not_leak_the_path(): void
    {
        /*
         * Jetstream pointe ses liens vers /dashboard. En redirection publique,
         * l'en-tête `Location` aurait livré le chemin à qui le demandait.
         */
        $reponse = $this->get('/dashboard');

        $this->assertStringNotContainsString(
            $this->chemin(),
            (string) $reponse->headers->get('Location'),
        );
    }

    public function test_staff_still_reach_the_back_office_at_its_new_address(): void
    {
        $this->actingAs(User::factory()->create(['role' => User::ROLE_EDITOR]))
            ->get('/'.$this->chemin())
            ->assertOk();
    }

    // ------------------------------------------------------------------ IP

    public function test_an_empty_allowlist_lets_everyone_through(): void
    {
        /*
         * Volontaire : une liste oubliée au moment d'une mise en ligne
         * enfermerait dehors, sans recours sans accès au serveur.
         */
        config(['admin.ip_allowlist' => []]);

        $this->actingAs(User::factory()->create(['role' => User::ROLE_EDITOR]))
            ->get('/'.$this->chemin())
            ->assertOk();
    }

    public function test_an_address_outside_the_allowlist_is_turned_away(): void
    {
        config(['admin.ip_allowlist' => ['203.0.113.5']]);

        // 404 et non 403 : un 403 confirmerait que le chemin est le bon.
        $this->actingAs(User::factory()->create(['role' => User::ROLE_ADMIN]))
            ->withServerVariables(['REMOTE_ADDR' => '198.51.100.9'])
            ->get('/'.$this->chemin())
            ->assertNotFound();
    }

    public function test_a_listed_address_passes(): void
    {
        config(['admin.ip_allowlist' => ['203.0.113.5']]);

        $this->actingAs(User::factory()->create(['role' => User::ROLE_ADMIN]))
            ->withServerVariables(['REMOTE_ADDR' => '203.0.113.5'])
            ->get('/'.$this->chemin())
            ->assertOk();
    }

    public function test_the_ip_filter_runs_before_authentication(): void
    {
        /*
         * Une adresse refusée ne doit pas même atteindre le formulaire de
         * connexion : sinon le 302 vers /login trahit que le chemin existe.
         */
        config(['admin.ip_allowlist' => ['203.0.113.5']]);

        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.9'])
            ->get('/'.$this->chemin())
            ->assertNotFound();
    }

    // ------------------------------------------------------- Second facteur

    public function test_an_admin_without_a_second_factor_is_sent_to_set_one_up(): void
    {
        config(['admin.require_two_factor_for_admins' => true]);

        $this->actingAs(User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'two_factor_confirmed_at' => null,
        ]))
            ->get('/'.$this->chemin())
            ->assertRedirect(route('profile.show'));
    }

    public function test_an_admin_without_a_second_factor_can_still_open_the_page_that_sets_one_up(): void
    {
        /*
         * Le scénario catastrophe : exiger le second facteur, et renvoyer
         * vers une page elle-même protégée par cette exigence. Personne ne
         * rentrerait plus. La page de profil vit hors du back-office, et
         * c'est ce test qui le garantit.
         */
        config(['admin.require_two_factor_for_admins' => true]);

        $this->actingAs(User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'two_factor_confirmed_at' => null,
        ]))
            ->get(route('profile.show'))
            ->assertOk();
    }

    public function test_an_admin_with_a_confirmed_second_factor_goes_through(): void
    {
        config(['admin.require_two_factor_for_admins' => true]);

        $this->actingAs(User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'two_factor_confirmed_at' => now(),
        ]))
            ->get('/'.$this->chemin())
            ->assertOk();
    }

    // ------------------------------------------------------------- Journal

    /**
     * Détourne le canal `auth` vers un fichier à nous, le temps du test.
     */
    private function journalTemporaire(): string
    {
        $chemin = storage_path('logs/auth-test-'.uniqid().'.log');

        config(['logging.channels.auth' => [
            'driver' => 'single',
            'path' => $chemin,
            'level' => 'info',
        ]]);

        return $chemin;
    }

    public function test_a_refused_login_is_written_down(): void
    {
        $journal = $this->journalTemporaire();
        $compte = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->post('/'.$this->chemin().'/login', [
            'email' => $compte->email,
            'password' => 'ce-n-est-pas-le-bon',
        ]);

        $contenu = (string) file_get_contents($journal);
        @unlink($journal);

        $this->assertStringContainsString('Connexion refusée', $contenu);
        $this->assertStringContainsString($compte->email, $contenu);
        // Le mot de passe essayé ne doit jamais atterrir dans un journal.
        $this->assertStringNotContainsString('ce-n-est-pas-le-bon', $contenu);
    }

    public function test_a_successful_login_is_written_down(): void
    {
        $journal = $this->journalTemporaire();
        $compte = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->post('/'.$this->chemin().'/login', [
            'email' => $compte->email,
            'password' => 'password',
        ]);

        $contenu = (string) file_get_contents($journal);
        @unlink($journal);

        $this->assertStringContainsString('Connexion réussie', $contenu);
        $this->assertStringContainsString($compte->email, $contenu);
    }

    public function test_editors_are_not_asked_for_a_second_factor(): void
    {
        /*
         * Les rédacteurs publient ; ils ne gèrent ni les comptes ni la
         * configuration. Leur imposer le second facteur coûterait plus en
         * comptes bloqués qu'il ne rapporterait.
         */
        config(['admin.require_two_factor_for_admins' => true]);

        $this->actingAs(User::factory()->create([
            'role' => User::ROLE_EDITOR,
            'two_factor_confirmed_at' => null,
        ]))
            ->get('/'.$this->chemin())
            ->assertOk();
    }
}
