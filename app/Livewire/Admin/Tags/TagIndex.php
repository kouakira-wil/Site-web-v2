<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Tags;

use App\Models\Tag;
use App\Support\ShortDash;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Étiquettes des actualités : les créer, les renommer, les supprimer.
 */
#[Layout('layouts.admin')]
#[Title('Étiquettes')]
class TagIndex extends Component
{
    public string $name = '';

    public ?int $editingId = null;

    public string $editingName = '';

    public function create(): void
    {
        $this->name = ShortDash::clean(trim($this->name));
        $data = $this->validate(['name' => Tag::nameRules()], [], ['name' => 'nom']);

        Tag::query()->create($data);

        $this->reset('name');
        $this->dispatch('notify', message: 'Étiquette ajoutée.');
    }

    public function edit(int $tagId): void
    {
        $tag = Tag::query()->findOrFail($tagId);

        $this->resetValidation();
        $this->editingId = $tag->id;
        $this->editingName = $tag->name;
    }

    public function cancel(): void
    {
        $this->reset('editingId', 'editingName');
        $this->resetValidation();
    }

    public function rename(): void
    {
        $tag = Tag::query()->findOrFail($this->editingId);

        $this->editingName = ShortDash::clean(trim($this->editingName));
        $this->validate(
            ['editingName' => Tag::nameRules($tag)],
            [],
            ['editingName' => 'nom'],
        );

        $tag->name = $this->editingName;

        // L'adresse d'une étiquette déjà employée ne bouge pas : des liens y mènent.
        if (! $tag->posts()->exists()) {
            $tag->slug = '';
        }

        $tag->save();

        $this->cancel();
        $this->dispatch('notify', message: 'Étiquette renommée.');
    }

    public function delete(int $tagId): void
    {
        Tag::query()->findOrFail($tagId)->delete();

        $this->cancel();
        $this->dispatch('notify', message: 'Étiquette supprimée.');
    }

    public function render(): View
    {
        return view('livewire.admin.tags.index', [
            'tags' => Tag::query()->withCount('posts')->orderBy('name')->get(),
        ]);
    }
}
