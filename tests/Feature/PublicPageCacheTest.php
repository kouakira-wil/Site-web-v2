<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Http\Middleware\CachePublicPage;
use App\Models\TeamMember;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class PublicPageCacheTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    public function test_second_visit_is_served_from_cache(): void
    {
        $this->get('/contact')->assertOk()->assertHeader('X-Page-Cache', 'MISS');
        $this->get('/contact')->assertOk()->assertHeader('X-Page-Cache', 'HIT');
    }

    public function test_cached_page_carries_the_current_visitor_csrf_token(): void
    {
        $this->get('/contact')->assertHeader('X-Page-Cache', 'MISS');

        $this->withSession(['_token' => 'jeton-du-second-visiteur']);

        $response = $this->get('/contact')->assertHeader('X-Page-Cache', 'HIT');

        $response->assertSee('content="jeton-du-second-visiteur"', false);
        $response->assertDontSee('__ESCAT_PAGE_CACHE_CSRF__', false);
    }

    public function test_page_after_a_form_submission_is_not_cached(): void
    {
        $this->get('/contact')->assertHeader('X-Page-Cache', 'MISS');

        $this->withSession(['_flash.old' => ['status'], 'status' => 'Merci !'])
            ->get('/contact')
            ->assertHeaderMissing('X-Page-Cache');
    }

    public function test_query_strings_and_logged_in_users_bypass_the_cache(): void
    {
        $this->get('/contact?ref=x')->assertHeaderMissing('X-Page-Cache');

        $this->actingAs(User::factory()->create())
            ->get('/contact')
            ->assertHeaderMissing('X-Page-Cache');
    }

    public function test_saving_content_refreshes_cached_pages(): void
    {
        $this->get('/contact')->assertHeader('X-Page-Cache', 'MISS');
        $this->get('/contact')->assertHeader('X-Page-Cache', 'HIT');

        TeamMember::factory()->create();

        $this->get('/contact')->assertHeader('X-Page-Cache', 'MISS');
    }

    public function test_invalidate_changes_the_cache_version(): void
    {
        $this->get('/contact');
        $before = Cache::get(CachePublicPage::VERSION_KEY);

        CachePublicPage::invalidate();

        $this->assertNotSame($before, Cache::get(CachePublicPage::VERSION_KEY));
    }
}
