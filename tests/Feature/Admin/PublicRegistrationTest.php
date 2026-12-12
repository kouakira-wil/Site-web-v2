<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Inscription publique.
 *
 * Le back-office n'a que deux rôles, `admin` et `editor`, et tous deux y
 * entrent. La colonne `role` vaut `editor` par défaut, et CreateNewUser ne
 * la renseigne pas : un compte créé depuis /register naissait donc rédacteur.
 */
class PublicRegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_registration_page_is_not_reachable(): void
    {
        $this->get('/register')->assertNotFound();
    }

    public function test_an_account_cannot_be_created_from_the_public_form(): void
    {
        $this->post('/register', [
            'name' => 'Inconnu',
            'email' => 'inconnu@example.test',
            'password' => 'correct-horse-battery-staple',
            'password_confirmation' => 'correct-horse-battery-staple',
        ])->assertNotFound();

        $this->assertDatabaseMissing('users', ['email' => 'inconnu@example.test']);
    }

    public function test_a_user_created_without_a_role_cannot_reach_the_back_office(): void
    {
        /*
         * Ceinture et bretelles : même si une inscription réapparaissait un
         * jour, un compte dont le rôle n'est pas choisi explicitement ne doit
         * pas ouvrir l'administration.
         */
        User::create([
            'name' => 'Inconnu',
            'email' => 'sans-role@example.test',
            'password' => bcrypt('correct-horse-battery-staple'),
        ]);

        // Relu depuis la base : c'est là que la valeur par défaut de la
        // colonne s'applique, pas sur l'objet qui vient d'être créé.
        $sansRole = User::where('email', 'sans-role@example.test')->firstOrFail();

        $this->assertFalse(
            $sansRole->canAccessAdminPanel(),
            "Le rôle attribué d'office est {$sansRole->role}, qui ouvre l'administration.",
        );

        $this->actingAs($sansRole)->get(route('admin.dashboard'))->assertForbidden();
    }
}
