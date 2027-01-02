<div>
    <x-admin.heading title="Filières" :breadcrumb="['Administration' => route('admin.dashboard'), 'Filières' => null]" subtitle="Gérez les filières affichées sur le site public.">
        <x-slot:actions>
            <x-admin.button :href="route('admin.projects.create')">Nouvelle filière</x-admin.button>
        </x-slot:actions>
    </x-admin.heading>

    <div class="mb-8 flex flex-wrap gap-4">
        <div class="min-w-64 flex-1">
            <label for="recherche" class="sr-only">Rechercher une filière</label>
            <input
                id="recherche"
                type="search"
                wire:model.live.debounce.300ms="search"
                placeholder="Rechercher une filière…"
                class="w-full rounded-full border-transparent bg-white px-5 py-3 text-sm focus:border-brand focus:ring-0"
            >
        </div>

        <div>
            <label for="filtre-statut" class="sr-only">Filtrer par statut</label>
            <select
                id="filtre-statut"
                wire:model.live="status"
                class="rounded-full border-transparent bg-white px-5 py-3 text-sm focus:border-brand focus:ring-0"
            >
                <option value="">Tous les statuts</option>
                <option value="published">Publiés</option>
                <option value="draft">Brouillons</option>
            </select>
        </div>
    </div>

    <div class="overflow-hidden rounded-card bg-white">
        <div class="relative overflow-x-auto">
            <table class="w-full min-w-[52rem] text-left text-sm">
                <thead class="border-b border-app-line text-[13px] text-app-muted">
                    <tr>
                        <th scope="col" class="px-6 py-4 font-medium">Filière</th>
                        <th scope="col" class="px-6 py-4 font-medium">Pôle</th>
                        <th scope="col" class="px-6 py-4 font-medium">Statut</th>
                        <th scope="col" class="px-6 py-4 font-medium">Mise en avant</th>
                        <th scope="col" class="px-6 py-4 font-medium">Modifié</th>
                        <th scope="col" class="px-6 py-4 text-right font-medium">Actions</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-app-line">
                    @forelse ($projects as $project)
                        <tr wire:key="projet-{{ $project->id }}" class="hover:bg-paper-warm/50">
                            <td class="px-6 py-4">
                                <a href="{{ route('admin.projects.edit', $project) }}" class="font-medium hover:text-accent">
                                    {{ $project->title }}
                                </a>
                                @if ($project->client)
                                    <p class="text-xs text-ink-muted">{{ $project->client }}</p>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-ink/65">{{ $project->category?->name ?? '-' }}</td>
                            <td class="px-6 py-4"><x-admin.status-pill :status="$project->status" /></td>
                            <td class="px-6 py-4">
                                <button
                                    type="button"
                                    wire:click="toggleFeatured({{ $project->id }})"
                                    class="text-lg leading-none transition-colors {{ $project->is_featured ? 'text-accent' : 'text-ink/25 hover:text-ink-muted' }}"
                                    aria-pressed="{{ $project->is_featured ? 'true' : 'false' }}"
                                >
                                    <span class="sr-only">Basculer la mise en avant de {{ $project->title }}</span>
                                    <span aria-hidden="true">{{ $project->is_featured ? '★' : '☆' }}</span>
                                </button>
                            </td>
                            <td class="px-6 py-4 text-ink-muted">{{ $project->updated_at->diffForHumans() }}</td>
                            <td class="px-6 py-4">
                                <div class="flex items-center justify-end gap-4">
                                    <a href="{{ route('admin.projects.edit', $project) }}" class="link-underline text-ink/60 hover:text-ink">
                                        Modifier
                                    </a>
                                    <button
                                        type="button"
                                        wire:click="delete({{ $project->id }})"
                                        wire:confirm="Supprimer « {{ str_replace('|', '/', $project->title) }} » ?|La filière sera retirée du site."
                                        class="link-underline text-red-600 hover:text-red-700"
                                    >
                                        Supprimer
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-16 text-center text-ink-muted">
                                Aucune filière ne correspond à cette recherche.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-8">
        {{ $projects->links() }}
    </div>
</div>
