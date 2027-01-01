<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Livewire\Admin\Posts\PostForm;
use App\Livewire\Admin\Tags\TagIndex;
use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Étiquettes : visibles sous l'article, cliquables, gérées dans l'administration. */
final class TagTest extends TestCase
{
    use RefreshDatabase;

    private function staff(): void
    {
        $this->actingAs(User::factory()->create(['role' => User::ROLE_ADMIN]));
    }

    public function test_an_article_links_to_each_of_its_tags(): void
    {
        $tag = Tag::query()->create(['name' => 'Réseaux']);
        $post = Post::factory()->create();
        $post->tags()->attach($tag);

        $this->get(route('posts.show', $post))->assertOk()
            ->assertSee(route('posts.tag', $tag), false)->assertSee('Réseaux');
    }

    public function test_an_article_without_tags_shows_no_empty_block(): void
    {
        $this->get(route('posts.show', Post::factory()->create()))->assertOk()->assertDontSee('article-etiquettes', false);
    }

    public function test_the_tag_page_lists_only_its_published_articles(): void
    {
        $tag = Tag::query()->create(['name' => 'Réseaux']);
        $tag->posts()->attach(Post::factory()->create(['title' => 'Avec étiquette']));
        $tag->posts()->attach(Post::factory()->create(['title' => 'Encore brouillon', 'status' => Post::STATUS_DRAFT]));
        Post::factory()->create(['title' => 'Sans étiquette']);

        $this->get('/journal/etiquette/reseaux')->assertOk()
            ->assertSee('Avec étiquette')->assertDontSee('Encore brouillon')->assertDontSee('Sans étiquette');
    }

    public function test_a_tag_without_published_article_has_no_page(): void
    {
        Tag::query()->create(['name' => 'Stages']);

        $this->get('/journal/etiquette/stages')->assertNotFound();
    }

    public function test_visitors_cannot_open_the_management_screen(): void
    {
        $this->get(route('admin.posts.tags'))->assertRedirect();
    }

    public function test_staff_can_open_the_management_screen(): void
    {
        $this->staff();

        $this->get(route('admin.posts.tags'))->assertOk()->assertSee('Nouvelle étiquette');
    }

    public function test_staff_add_a_tag_once(): void
    {
        $this->staff();

        Livewire::test(TagIndex::class)->set('name', '  Finances ')->call('create')->assertHasNoErrors()
            ->set('name', 'Finances')->call('create')->assertHasErrors('name')
            ->set('name', ' ')->call('create')->assertHasErrors('name');

        $this->assertSame(['Finances'], Tag::query()->pluck('name')->all());
    }

    public function test_renaming_keeps_the_address_of_a_tag_in_use(): void
    {
        $this->staff();
        $employee = Tag::query()->create(['name' => 'Diplômés']);
        $employee->posts()->attach(Post::factory()->create());
        $libre = Tag::query()->create(['name' => 'Stages']);

        Livewire::test(TagIndex::class)
            ->call('edit', $employee->id)->set('editingName', 'Anciens')->call('rename')->assertHasNoErrors()
            ->call('edit', $libre->id)->set('editingName', 'Réseaux')->call('rename')->assertHasNoErrors();

        $this->assertSame(['Anciens', 'diplomes'], [$employee->fresh()->name, $employee->fresh()->slug]);
        $this->assertSame(['Réseaux', 'reseaux'], [$libre->fresh()->name, $libre->fresh()->slug]);
    }

    public function test_deleting_a_tag_keeps_its_articles(): void
    {
        $this->staff();
        $tag = Tag::query()->create(['name' => 'Stages']);
        $post = Post::factory()->create();
        $post->tags()->attach($tag);

        Livewire::test(TagIndex::class)->call('delete', $tag->id);

        $this->assertModelMissing($tag);
        $this->assertModelExists($post);
        $this->assertSame(0, $post->tags()->count());
    }

    public function test_a_tag_can_be_added_while_writing_an_article(): void
    {
        $this->staff();

        $formulaire = Livewire::test(PostForm::class)->set('newTag', 'Énergie')->call('addTag')->assertHasNoErrors()
            ->assertSet('newTag', '')->assertSee('Énergie');

        $this->assertEquals([Tag::query()->sole()->id], $formulaire->get('selectedTags'));

        // Retapée, elle est simplement cochée : pas de doublon.
        $formulaire->set('selectedTags', [])->set('newTag', 'Énergie')->call('addTag')->assertHasNoErrors();
        $this->assertSame(1, Tag::query()->count());
        $this->assertEquals([Tag::query()->sole()->id], $formulaire->get('selectedTags'));
    }
}
