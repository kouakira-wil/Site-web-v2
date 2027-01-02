<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** La mesure des visites se fait sans bandeau, peut être refusée et ignore l'administration. */
final class AudienceMeasurementTest extends TestCase
{
    use RefreshDatabase;

    public function test_nothing_is_shown_without_an_identifier(): void
    {
        config(['services.google_analytics.id' => null]);

        $this->get('/')->assertOk()->assertDontSee('data-mesure', false);
    }

    public function test_visits_are_measured_without_a_banner_and_can_be_refused(): void
    {
        config(['services.google_analytics.id' => 'G-ESSAI']);

        $this->get('/')->assertOk()
            ->assertSee('data-mesure="G-ESSAI"', false)
            ->assertSee('Refuser les cookies')
            ->assertDontSee('data-mesure-bandeau', false);
    }

    public function test_the_back_office_is_never_measured(): void
    {
        config(['services.google_analytics.id' => 'G-ESSAI']);
        $this->actingAs(User::factory()->create(['role' => User::ROLE_ADMIN]));

        $this->get(route('admin.posts.create'))->assertOk()->assertDontSee('G-ESSAI', false);
    }
}
