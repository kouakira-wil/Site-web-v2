<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Http\Middleware\EnsureAdminsUseTwoFactor;
use App\Http\Middleware\EnsureUserIsStaff;
use App\Http\Middleware\RestrictBackOfficeToKnownIps;
use App\Livewire\Admin\Pages\PageHeaderForm;
use App\Models\ContactMessage;
use App\Models\PageHeader;
use App\Models\User;
use App\Support\Markdown;
use App\Support\SafeLink;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\PageHeaderSeeder;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Validator;
use Livewire\Features\SupportFileUploads\FileUploadConfiguration;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_page_carries_the_security_headers(): void
    {
        $response = $this->get('https://localhost/contact')->assertOk();

        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('Strict-Transport-Security');
        $this->assertStringContainsString("frame-ancestors 'self'", $response->headers->get('Content-Security-Policy'));
    }

    public function test_hsts_is_not_sent_over_plain_http(): void
    {
        $this->get('http://localhost/contact')->assertHeaderMissing('Strict-Transport-Security');
    }

    public function test_the_session_cookie_is_closed_to_scripts(): void
    {
        $this->assertTrue(config('session.http_only'));
        $this->assertSame('lax', config('session.same_site'));
    }

    public function test_passwords_are_hashed(): void
    {
        $user = User::factory()->create(['password' => 'une-phrase-de-passe']);
        $stored = DB::table('users')->where('id', $user->id)->value('password');

        $this->assertNotSame('une-phrase-de-passe', $stored);
        $this->assertTrue(Hash::check('une-phrase-de-passe', $stored));
    }

    public function test_short_passwords_are_refused(): void
    {
        $rules = ['password' => \Illuminate\Validation\Rules\Password::default()];

        $this->assertTrue(Validator::make(['password' => 'password'], $rules)->fails());
        $this->assertFalse(Validator::make(['password' => 'une-phrase-de-passe'], $rules)->fails());
    }

    public function test_login_is_blocked_after_five_failures(): void
    {
        $user = User::factory()->create();

        foreach (range(1, 5) as $attempt) {
            $this->post(route('login'), ['email' => $user->email, 'password' => 'faux'])->assertRedirect();
        }

        $this->post(route('login'), ['email' => $user->email, 'password' => 'faux'])->assertTooManyRequests();
    }

    public function test_one_address_cannot_try_many_accounts(): void
    {
        foreach (range(1, 20) as $attempt) {
            $this->post(route('login'), ['email' => "compte{$attempt}@example.test", 'password' => 'faux'])->assertRedirect();
        }

        $this->post(route('login'), ['email' => 'autre@example.test', 'password' => 'faux'])->assertTooManyRequests();
    }

    public function test_reset_requests_are_limited(): void
    {
        foreach (range(1, 30) as $attempt) {
            $this->post(route('password.email'), ['email' => "compte{$attempt}@example.test"])->assertRedirect();
        }

        $this->post(route('password.email'), ['email' => 'autre@example.test'])->assertTooManyRequests();
    }

    public function test_reset_form_does_not_reveal_which_accounts_exist(): void
    {
        $user = User::factory()->create();

        $known = $this->post(route('password.email'), ['email' => $user->email]);
        $known->assertSessionHasNoErrors();
        $message = session('status');

        $unknown = $this->post(route('password.email'), ['email' => 'inconnu@example.test']);
        $unknown->assertSessionHasNoErrors();

        $this->assertNotEmpty($message);
        $this->assertSame($message, session('status'));
    }

    public function test_reset_links_expire_after_an_hour(): void
    {
        $user = User::factory()->create();
        $token = Password::createToken($user);

        $this->assertTrue(Password::tokenExists($user, $token));
        $this->travel(61)->minutes();
        $this->assertFalse(Password::tokenExists($user, $token));
    }

    public function test_a_form_without_csrf_token_is_refused(): void
    {
        // Laravel coupe ce contrôle pendant les tests : on le rétablit.
        $this->app['env'] = 'local';
        $this->app->instance('env', 'local');
        $middleware = new class($this->app, $this->app['encrypter']) extends ValidateCsrfToken
        {
            protected function runningUnitTests(): bool
            {
                return false;
            }
        };
        $this->app->instance(ValidateCsrfToken::class, $middleware);

        $this->post(route('contact.store'), ['name' => 'Robot'])->assertStatus(419);
    }

    public function test_access_is_rechecked_on_every_livewire_action(): void
    {
        $persistent = Livewire::getPersistentMiddleware();

        $this->assertContains(EnsureUserIsStaff::class, $persistent);
        $this->assertContains(EnsureAdminsUseTwoFactor::class, $persistent);
        $this->assertContains(RestrictBackOfficeToKnownIps::class, $persistent);
    }

    public function test_an_account_stripped_of_its_role_can_no_longer_act(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_EDITOR]);
        $message = ContactMessage::query()->create([
            'name' => 'Ada', 'email' => 'ada@example.test', 'message' => 'Une demande de renseignements.',
        ]);

        $page = $this->actingAs($user)->get(route('admin.messages.index'))->assertOk()->getContent();
        preg_match_all('/wire:snapshot="([^"]+)"/', $page, $found);
        $snapshot = collect($found[1])->map(fn (string $s): string => html_entity_decode($s, ENT_QUOTES))
            ->first(fn (string $s): bool => str_contains($s, 'admin.messages.message-index'));
        $this->assertNotNull($snapshot);

        $user->forceFill(['role' => User::ROLE_NONE])->save();
        $this->app['auth']->forgetGuards();

        $this->actingAs($user->fresh())
            ->withHeader('X-Livewire', 'true')
            ->postJson(Livewire::getUpdateUri(), ['components' => [[
                'snapshot' => $snapshot,
                'updates' => [],
                'calls' => [['path' => '', 'method' => 'delete', 'params' => [$message->id]]],
            ]]])
            ->assertForbidden();

        $this->assertModelExists($message);
    }

    /** @return array<string, array{string, bool}> */
    public static function links(): array
    {
        return [
            'chemin' => ['/contact', true],
            'ancre' => ['#faq', true],
            'https' => ['https://escat.org/filieres?a=1', true],
            'courriel' => ['mailto:contact@example.test', true],
            'script' => ['javascript:alert(1)', false],
            'script en majuscules' => ['JaVaScRiPt:alert(1)', false],
            'données' => ['data:text/html,x', false],
            'autre site masqué' => ['//pirate.test', false],
            'antislash' => ['/\\pirate.test', false],
            'retour à la ligne' => ["/contact\njavascript:alert(1)", false],
        ];
    }

    #[DataProvider('links')]
    public function test_button_links_only_accept_safe_targets(string $link, bool $accepted): void
    {
        $this->assertSame($accepted, Validator::make(['l' => $link], ['l' => [SafeLink::RULE]])->passes());
    }

    public function test_the_page_form_refuses_a_script_link(): void
    {
        $this->actingAs(User::factory()->create(['role' => User::ROLE_ADMIN]));
        $this->seed(PageHeaderSeeder::class);
        $header = PageHeader::query()->firstOrFail();

        Livewire::test(PageHeaderForm::class, ['header' => $header])
            ->set('cta_url', 'javascript:alert(1)')
            ->call('save')
            ->assertHasErrors('cta_url');
    }

    public function test_article_text_cannot_carry_a_script(): void
    {
        $html = (string) Markdown::toHtml('<script>alert(1)</script> [clic](javascript:alert(1))');

        $this->assertStringNotContainsString('<script', $html);
        $this->assertStringNotContainsString('javascript:', $html);
    }

    public function test_search_text_is_escaped_and_never_read_as_sql(): void
    {
        $this->get('/recherche?q='.urlencode("' OR 1=1 -- <script>alert(1)</script>"))
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_uploads_only_accept_images_under_four_megabytes(): void
    {
        $rules = ['f' => FileUploadConfiguration::rules()];

        $this->assertTrue(Validator::make(['f' => UploadedFile::fake()->image('photo.jpg')], $rules)->passes());
        $this->assertTrue(Validator::make(['f' => UploadedFile::fake()->create('porte.php', 2, 'application/x-php')], $rules)->fails());
        $this->assertTrue(Validator::make(['f' => UploadedFile::fake()->create('dessin.svg', 2, 'image/svg+xml')], $rules)->fails());
        $this->assertTrue(Validator::make(['f' => UploadedFile::fake()->image('lourde.jpg')->size(4097)], $rules)->fails());
    }

    public function test_development_data_never_reaches_production(): void
    {
        $this->app->instance('env', 'production');
        $this->expectException(\RuntimeException::class);

        (new DatabaseSeeder)->run();
    }

    public function test_the_unused_api_is_closed(): void
    {
        $this->getJson('/api/user')->assertNotFound();
    }
}
