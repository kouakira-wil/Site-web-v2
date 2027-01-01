<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Livewire\Admin\Messages\MessageIndex;
use App\Livewire\Admin\Posts\PostForm;
use App\Models\ContactMessage;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class MessageBulkActionsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create(['role' => User::ROLE_EDITOR]));
    }

    public function test_a_message_is_marked_read_without_opening_it(): void
    {
        $message = ContactMessage::factory()->create();

        Livewire::test(MessageIndex::class)->call('markRead', $message->id)->assertSet('openId', null);

        $this->assertSame(ContactMessage::STATUS_READ, $message->refresh()->status);
        $this->assertNotNull($message->read_at);
    }

    public function test_everything_is_marked_read_without_touching_handled_messages(): void
    {
        ContactMessage::factory()->count(30)->create();
        $replied = ContactMessage::factory()->create(['status' => ContactMessage::STATUS_REPLIED]);

        Livewire::test(MessageIndex::class)
            ->assertSee('30 non lus')
            ->call('markEverythingRead')
            ->assertDispatched('unread-updated', count: 0);

        $this->assertSame(0, ContactMessage::query()->unread()->count());
        $this->assertSame(ContactMessage::STATUS_REPLIED, $replied->refresh()->status);
    }

    public function test_only_selected_messages_are_deleted(): void
    {
        [$first, $second, $kept] = ContactMessage::factory()->count(3)->create();

        Livewire::test(MessageIndex::class)
            ->set('selected', [(string) $first->id, (string) $second->id, 'x'])
            ->assertSee('2 sélectionnés')
            ->call('deleteSelected')
            ->assertSet('selected', []);

        $this->assertSame([$kept->id], ContactMessage::query()->pluck('id')->all());
    }

    public function test_deleting_without_a_selection_removes_nothing(): void
    {
        ContactMessage::factory()->count(2)->create();

        Livewire::test(MessageIndex::class)->call('deleteSelected');

        $this->assertDatabaseCount('contact_messages', 2);
    }

    public function test_select_all_covers_the_visible_page_only(): void
    {
        ContactMessage::factory()->count(30)->create();

        $page = Livewire::test(MessageIndex::class)->call('togglePage');
        $this->assertCount(25, $page->get('selected'));

        $page->call('togglePage')->assertSet('selected', []);
        $page->call('togglePage')->call('nextPage')->assertSet('selected', []);
    }

    public function test_the_messages_of_one_sender_can_be_isolated(): void
    {
        $spam = ContactMessage::factory()->create(['email' => 'rafale@example.test', 'ip_address' => '203.0.113.9']);
        $sameIp = ContactMessage::factory()->create(['email' => 'autre@example.test', 'ip_address' => '203.0.113.9']);
        $sameMail = ContactMessage::factory()->create(['email' => 'rafale@example.test', 'ip_address' => null]);
        $honest = ContactMessage::factory()->create(['email' => 'parent@example.test', 'ip_address' => '198.51.100.4']);

        Livewire::test(MessageIndex::class)
            ->call('showSender', $spam->id)
            ->assertDontSee('parent@example.test')
            ->call('delete', $spam->id)
            ->assertDontSee('parent@example.test')
            ->call('togglePage')
            ->call('deleteSelected');

        $this->assertModelMissing($spam);
        $this->assertModelMissing($sameIp);
        $this->assertModelMissing($sameMail);
        $this->assertModelExists($honest);
    }

    public function test_opening_a_message_shows_it_and_marks_it_read(): void
    {
        $older = ContactMessage::factory()->create(['created_at' => now()->subDay()]);
        $newer = ContactMessage::factory()->create(['message' => 'Bonjour, je souhaite inscrire ma fille.']);

        Livewire::test(MessageIndex::class)
            ->call('open', $newer->id)
            ->assertSee('Répondre par e-mail')
            ->assertViewHas('olderId', $older->id)
            ->assertViewHas('newerId', null);

        $this->assertSame(ContactMessage::STATUS_READ, $newer->refresh()->status);
    }

    public function test_neighbours_follow_the_order_when_dates_are_equal(): void
    {
        $date = now()->startOfSecond();
        [$first, $second, $third] = ContactMessage::factory()->count(3)->create(['created_at' => $date]);

        Livewire::test(MessageIndex::class)
            ->call('open', $second->id)
            ->assertViewHas('newerId', $third->id)
            ->assertViewHas('olderId', $first->id)
            ->assertViewHas('position', 2);
    }

    public function test_a_message_put_back_to_unread_closes_and_stays_unread(): void
    {
        $message = ContactMessage::factory()->create();

        Livewire::test(MessageIndex::class)
            ->call('open', $message->id)
            ->call('setStatus', $message->id, ContactMessage::STATUS_NEW)
            ->assertSet('openId', null);

        $this->assertSame(ContactMessage::STATUS_NEW, $message->refresh()->status);
        $this->assertNull($message->read_at);
    }

    public function test_messages_are_searchable_and_wildcards_are_escaped(): void
    {
        ContactMessage::factory()->create(['subject' => 'Inscription en Licence']);
        ContactMessage::factory()->create(['subject' => 'Partenariat']);

        Livewire::test(MessageIndex::class)
            ->set('search', 'licence')
            ->assertSee('Inscription en Licence')
            ->assertDontSee('Partenariat')
            ->set('search', '%')
            ->assertSee('Aucun message ne correspond');
    }

    public function test_every_back_office_page_and_the_profile_render(): void
    {
        foreach (['dashboard', 'projects.index', 'projects.create', 'posts.index', 'posts.create', 'team.index', 'team.create', 'testimonials.index', 'testimonials.create', 'pages.index', 'search', 'messages.index', 'newsletter.index'] as $page) {
            $this->get(route('admin.'.$page))->assertOk();
        }

        $this->get(route('profile.show'))->assertOk()->assertSee('Mon profil');
    }

    public function test_an_account_without_rights_sees_no_menu_on_its_profile(): void
    {
        $this->actingAs(User::factory()->create(['role' => User::ROLE_NONE]));

        $this->get(route('profile.show'))->assertOk()->assertDontSee(route('admin.messages.index'));
    }

    public function test_emptying_the_last_page_goes_back_instead_of_showing_nothing(): void
    {
        $oldest = ContactMessage::factory()->create(['created_at' => now()->subYear()]);
        ContactMessage::factory()->count(25)->create();

        Livewire::test(MessageIndex::class)
            ->call('setPage', 2)
            ->call('delete', $oldest->id)
            ->assertDontSee('Aucun message dans ce dossier')
            ->assertViewHas('messages', fn ($messages): bool => $messages->count() === 25);
    }

    public function test_a_message_pushed_to_another_page_is_no_longer_selected(): void
    {
        $oldest = ContactMessage::factory()->create(['created_at' => now()->subYear()]);
        ContactMessage::factory()->count(24)->create();

        $screen = Livewire::test(MessageIndex::class)->set('selected', [$oldest->id]);
        ContactMessage::factory()->create();

        $screen->call('$refresh')->assertSet('selected', []);
    }

    public function test_a_dated_draft_is_not_announced_as_a_scheduled_publication(): void
    {
        Post::factory()->create(['title' => 'Brouillon daté', 'status' => Post::STATUS_DRAFT, 'published_at' => now()->addWeek()]);

        $this->get(route('admin.dashboard'))->assertOk()->assertDontSee('Brouillon daté');
    }

    public function test_the_profile_hides_the_menu_when_the_address_is_refused(): void
    {
        config(['admin.ip_allowlist' => ['203.0.113.9']]);

        $this->get(route('profile.show'))->assertOk()->assertDontSee(route('admin.messages.index'));
    }

    public function test_a_saved_article_is_announced_by_the_next_page(): void
    {
        $post = Post::factory()->create();

        Livewire::test(PostForm::class, ['post' => $post])
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('admin.posts.edit', $post));

        $this->withSession(['notify' => 'Actualité enregistrée.'])
            ->get(route('admin.posts.edit', $post))
            ->assertSee('data-message="Actualité enregistrée."', false)
            ->assertSee('id="fenetre-confirmation"', false);
    }
}
