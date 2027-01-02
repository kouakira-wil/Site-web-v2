<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** La mesure des visites attend l'accord du visiteur et ignore l'administration. */
final class AudienceMeasurementTest extends TestCase
{
    use RefreshDatabase;

    public function test_nothing_is_shown_without_an_identifier(): void
    {
        config(['services.google_analytics.id' => null]);

        $this->get('/')->assertOk()->assertDontSee('data-mesure-bandeau', false)->assertDontSee('data-mesure-choix', false);
    }

    public function test_the_visitor_is_asked_before_google_is_contacted(): void
    {
        config(['services.google_analytics.id' => 'G-ESSAI']);

        $this->get('/')->assertOk()
            ->assertSee('data-mesure-bandeau="G-ESSAI"', false)
            ->assertSeeInOrder(['Refuser', 'Accepter'])
            ->assertSee('data-mesure-choix', false)
            ->assertDontSee('googletagmanager', false);
    }

    public function test_the_back_office_is_never_measured(): void
    {
        config(['services.google_analytics.id' => 'G-ESSAI']);
        $this->actingAs(User::factory()->create(['role' => User::ROLE_ADMIN]));

        $this->get(route('admin.posts.create'))->assertOk()->assertDontSee('G-ESSAI', false);
    }
}
