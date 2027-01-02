<div>
    <x-admin.heading :title="$pageTitle" :breadcrumb="['Administration' => route('admin.dashboard'), 'Actualités' => route('admin.posts.index'), $pageTitle => null]">
        <x-slot:actions>
            <x-admin.button variant="ghost" :href="route('admin.posts.index')">Retour à la liste</x-admin.button>
            @if ($post?->exists && $post->isPublished())
                <x-admin.button variant="secondary" :href="route('posts.show', $post)">Voir en ligne</x-admin.button>
            @endif
        </x-slot:actions>
    </x-admin.heading>

    <form wire:submit="save" class="grid gap-10 lg:grid-cols-3">
        <div class="space-y-8 lg:col-span-2">
            <div class="space-y-8 rounded-card bg-white p-8">
            <x-admin.field label="Titre" for="titre-article" :error="$errors->first('title')">
                <input id="titre-article" type="text" wire:model.blur="title"
                       class="w-full border-0 border-b border-app-line bg-transparent px-0 py-3 text-2xl font-medium focus:border-brand focus:ring-0">
            </x-admin.field>

            <x-admin.field label="Identifiant d’URL" for="slug-article"
                           hint="Laissez vide pour le générer depuis le titre."
                           :error="$errors->first('slug')">
                <input id="slug-article" type="text" wire:model.blur="slug" placeholder="mon-article"
                       class="w-full border-0 border-b border-app-line bg-transparent px-0 py-2 text-sm focus:border-brand focus:ring-0">
            </x-admin.field>

            <x-admin.field label="Accroche" for="accroche-article"
                           hint="Reprise dans les listes, le partage social et en tête d’article."
                           :error="$errors->first('excerpt')">
                <textarea id="accroche-article" rows="3" wire:model.blur="excerpt"
                          class="w-full rounded-xl border-transparent bg-app-field px-4 py-3 text-sm focus:border-brand focus:ring-0"></textarea>
            </x-admin.field>

            <x-admin.field label="Contenu"
                           hint="Sélectionnez un mot, puis choisissez sa mise en forme dans la barre."
                           :error="$errors->first('body')">
                <x-admin.editor model="body" label="Contenu" placeholder="Écrivez votre article…" />
            </x-admin.field>
        </div>


            <div class="space-y-6 rounded-card bg-white p-8">
                <div>
                    <h2 class="font-display text-2xl">Images complémentaires</h2>
                    <p class="mt-1 text-xs text-ink-muted">Affichées sous l’image principale ; la mise en page s’adapte au nombre d’images.</p>
                </div>

                @if ($post?->exists && $post->images->isNotEmpty())
                    <ul class="grid grid-cols-2 gap-4 sm:grid-cols-3">
                        @foreach ($post->images as $image)
                            <li wire:key="image-{{ $image->id }}" class="group relative overflow-hidden rounded-card">
                                <img src="{{ $image->url() }}" alt="{{ $image->caption }}" class="aspect-square w-full object-cover">
                                <button type="button"
                                        wire:click="removeImage({{ $image->id }})"
                                        wire:confirm="Supprimer cette image ?|Cette action est définitive."
                                        class="absolute right-2 top-2 rounded-full bg-ink/80 px-3 py-1 text-xs text-paper opacity-0 transition-opacity group-hover:opacity-100 focus:opacity-100">
                                    Retirer
                                </button>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="text-sm text-ink-muted">Aucune image complémentaire.</p>
                @endif

                <x-admin.field label="Ajouter des images" for="galerie-article"
                               hint="JPG, PNG, WebP ou AVIF - 4 Mo maximum par fichier."
                               :error="$errors->first('gallery.*')">
                    <input id="galerie-article" type="file" multiple wire:model="gallery" accept="image/*"
                           class="block w-full text-sm file:mr-4 file:rounded-full file:border-0 file:bg-ink file:px-5 file:py-2.5 file:text-sm file:text-paper hover:file:bg-accent">
                </x-admin.field>

                <div wire:loading wire:target="gallery" class="text-sm text-ink-muted">Téléversement en cours…</div>
            </div>
        </div>

        <aside class="space-y-8">
            <div class="space-y-6 rounded-card bg-white p-6">
                <h2 class="font-display text-xl">Publication</h2>

                <x-admin.field label="Statut" for="statut-article" :error="$errors->first('status')">
                    <select id="statut-article" wire:model="status"
                            class="w-full rounded-xl border-transparent bg-app-field px-4 py-2.5 text-sm focus:border-brand focus:ring-0">
                        <option value="draft">Brouillon</option>
                        <option value="published">Publié</option>
                    </select>
                </x-admin.field>

                <x-admin.field label="Date de publication" for="date-article"
                               hint="Une date future programme la parution."
                               :error="$errors->first('published_at')">
                    <input id="date-article" type="datetime-local" wire:model="published_at"
                           class="w-full rounded-xl border-transparent bg-app-field px-4 py-2.5 text-sm focus:border-brand focus:ring-0">
                </x-admin.field>

                <x-admin.field label="Catégorie" for="categorie-article" :error="$errors->first('category_id')">
                    <select id="categorie-article" wire:model="category_id"
                            class="w-full rounded-xl border-transparent bg-app-field px-4 py-2.5 text-sm focus:border-brand focus:ring-0">
                        <option value="">Aucune</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}">{{ $category->name }}</option>
                        @endforeach
                    </select>
                </x-admin.field>
            </div>

                <fieldset class="min-w-0 space-y-4 rounded-card bg-white p-6">
                    <legend class="font-display text-xl">Étiquettes</legend>
                    <div class="space-y-3">
                        @foreach ($tags as $tag)
                            <label class="flex items-center gap-3 text-sm">
                                <input type="checkbox" value="{{ $tag->id }}" wire:model="selectedTags"
                                       class="rounded border-ink/30 text-accent focus:ring-accent">
                                <span>{{ $tag->name }}</span>
                            </label>
                        @endforeach
                    </div>

                    <x-admin.field label="Ajouter une étiquette" for="nouvelle-etiquette" :error="$errors->first('newTag')">
                        <div class="flex gap-2">
                            <input id="nouvelle-etiquette" type="text" wire:model="newTag" wire:keydown.enter.prevent="addTag" maxlength="40"
                                   class="min-w-0 flex-1 rounded-xl border-transparent bg-app-field px-4 py-2.5 text-sm focus:border-brand focus:ring-0">
                            <x-admin.button variant="secondary" wire:click="addTag">Ajouter</x-admin.button>
                        </div>
                    </x-admin.field>
                </fieldset>

            <div class="space-y-4 rounded-card bg-white p-6">
                <h2 class="font-display text-xl">Couverture</h2>

                @if ($cover?->isPreviewable())
                    <img src="{{ $cover->temporaryUrl() }}" alt="Aperçu de la nouvelle couverture" class="aspect-[16/10] w-full rounded-card object-cover">
                @elseif ($post?->coverUrl())
                    <img src="{{ $post->coverUrl() }}" alt="Couverture actuelle" class="aspect-[16/10] w-full rounded-card object-cover">
                    <button type="button" wire:click="removeCover" wire:confirm="Retirer l’image de couverture ?|Le fichier sera supprimé tout de suite.|Retirer"
                            class="link-underline text-sm text-red-600">
                        Retirer la couverture
                    </button>
                @endif

                <x-admin.field label="Remplacer l’image" for="couverture-article" :error="$errors->first('cover')">
                    <input id="couverture-article" type="file" wire:model="cover" accept="image/*"
                           class="block w-full text-sm file:mr-4 file:rounded-full file:border-0 file:bg-ink file:px-5 file:py-2.5 file:text-sm file:text-paper hover:file:bg-accent">
                </x-admin.field>

                <div wire:loading wire:target="cover" class="text-sm text-ink-muted">Téléversement en cours…</div>
            </div>

            <x-admin.button type="submit" class="w-full" wire:loading.attr="disabled" wire:target="save">
                <span wire:loading.remove wire:target="save">Enregistrer l’article</span>
                <span wire:loading wire:target="save">Enregistrement…</span>
            </x-admin.button>
        </aside>
    </form>
</div>
