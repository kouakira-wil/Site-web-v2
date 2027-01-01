<div>
    <x-admin.heading title="Étiquettes"
                     :breadcrumb="['Administration' => route('admin.dashboard'), 'Actualités' => route('admin.posts.index'), 'Étiquettes' => null]"
                     subtitle="Des mots-clés affichés sous les articles. Un clic montre tous ceux qui portent le même.">
        <x-slot:actions>
            <x-admin.button variant="ghost" :href="route('admin.posts.index')">Retour aux actualités</x-admin.button>
        </x-slot:actions>
    </x-admin.heading>

    <form wire:submit="create" class="mb-6 rounded-card bg-white p-6">
        <x-admin.field label="Nouvelle étiquette" for="nouvelle-etiquette" :error="$errors->first('name')">
            <div class="flex flex-wrap gap-3">
                <input id="nouvelle-etiquette" type="text" wire:model="name" maxlength="40" placeholder="Par exemple : Réseaux"
                       class="min-w-0 flex-1 basis-56 rounded-xl border-transparent bg-app-field px-4 py-2.5 text-sm focus:border-brand focus:ring-0">
                <x-admin.button type="submit">Ajouter</x-admin.button>
            </div>
        </x-admin.field>
    </form>

    <x-admin.card body-class="p-0">
        @forelse ($tags as $tag)
            <div wire:key="etiquette-{{ $tag->id }}"
                 class="flex flex-wrap items-center justify-between gap-4 border-b border-app-line px-5 py-3.5 last:border-b-0">
                @if ($editingId === $tag->id)
                    <form wire:submit="rename" class="w-full">
                        <x-admin.field label="Nouveau nom" for="renommer-etiquette" :error="$errors->first('editingName')">
                            <div class="flex flex-wrap gap-3">
                                <input id="renommer-etiquette" type="text" wire:model="editingName" maxlength="40" autofocus
                                       class="min-w-0 flex-1 basis-56 rounded-xl border-transparent bg-app-field px-4 py-2.5 text-sm focus:border-brand focus:ring-0">
                                <x-admin.button type="submit">Enregistrer</x-admin.button>
                                <x-admin.button variant="ghost" wire:click="cancel">Annuler</x-admin.button>
                            </div>
                        </x-admin.field>
                    </form>
                @else
                    <div class="min-w-0">
                        <p class="truncate text-sm font-medium">{{ $tag->name }}</p>
                        <p class="text-xs text-app-muted">{{ $tag->posts_count }} {{ $tag->posts_count > 1 ? 'articles' : 'article' }}</p>
                    </div>

                    <div class="flex shrink-0 items-center gap-3">
                        <x-admin.button variant="secondary" wire:click="edit({{ $tag->id }})" aria-label="Renommer {{ $tag->name }}">Renommer</x-admin.button>
                        <x-admin.button variant="danger" wire:click="delete({{ $tag->id }})" aria-label="Supprimer {{ $tag->name }}"
                                        wire:confirm="Supprimer « {{ str_replace('|', '/', $tag->name) }} » ?|Elle sera retirée des articles qui la portent. Les articles restent en ligne.">
                            Supprimer
                        </x-admin.button>
                    </div>
                @endif
            </div>
        @empty
            <p class="px-5 py-12 text-center text-[13px] text-app-muted">Aucune étiquette pour le moment.</p>
        @endforelse
    </x-admin.card>
</div>
