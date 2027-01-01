@php
    $totalActualites = collect($historique)->sum('actualites');
    $totalFilieres = collect($historique)->sum('filieres');
    $maximum = collect($historique)->flatMap(fn (array $m): array => [$m['actualites'], $m['filieres']])->max() ?: 1;

    // Courbe des messages : coordonnées en pourcentage de la zone de tracé.
    $sommet = max(collect($historique)->max('messages'), 4);
    $points = collect($historique)->values()->map(fn (array $m, int $i): array => [
        'x' => round(($i + 0.5) / count($historique) * 100, 2),
        'y' => round(100 - $m['messages'] / $sommet * 100, 2),
        'mois' => $m['mois'],
        'valeur' => $m['messages'],
    ]);
    $trace = $points->map(fn (array $p): string => $p['x'].','.$p['y'])->implode(' ');
    $aire = $points->map(fn (array $p): string => $p['x'].'% '.$p['y'].'%')->implode(', ')
        .', '.$points->last()['x'].'% 100%, '.$points->first()['x'].'% 100%';

    $totalContenus = array_sum($contenus);
    $partPubliee = $totalContenus > 0 ? round($contenus['publies'] / $totalContenus * 100) : 0;
    $partProgrammee = $totalContenus > 0 ? round($contenus['programmes'] / $totalContenus * 100) : 0;
@endphp

<div>
    <x-admin.heading title="Vue d’ensemble" :subtitle="'Bonjour '.auth()->user()->name.', voici l’état du site.'">
        <x-slot:actions>
            <x-admin.button variant="secondary" :href="route('admin.projects.create')">Nouvelle filière</x-admin.button>
            <x-admin.button :href="route('admin.posts.create')">Nouvelle actualité</x-admin.button>
        </x-slot:actions>
    </x-admin.heading>

    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-12">
        {{-- Part des contenus en ligne --}}
        <x-admin.card title="Contenus" class="xl:col-span-3">
            <ul class="grid grid-cols-2 gap-x-4 gap-y-2 text-[13px] text-app-muted">
                <li class="flex items-center gap-2"><span class="h-2.5 w-2.5 rounded-full bg-brand"></span>{{ $contenus['publies'] }} en ligne</li>
                <li class="flex items-center gap-2"><span class="h-2.5 w-2.5 rounded-full bg-lime-deep"></span>{{ $contenus['programmes'] }} programmé{{ $contenus['programmes'] > 1 ? 's' : '' }}</li>
                <li class="flex items-center gap-2"><span class="h-2.5 w-2.5 rounded-full bg-neutral-200"></span>{{ $contenus['brouillons'] }} brouillon{{ $contenus['brouillons'] > 1 ? 's' : '' }}</li>
            </ul>

            <div class="relative mx-auto mt-5 aspect-square w-full max-w-[210px]">
                <svg viewBox="0 0 120 120" class="h-full w-full -rotate-90" fill="none" aria-hidden="true">
                    <mask id="crans"><circle cx="60" cy="60" r="52" stroke="#fff" stroke-width="13" pathLength="120" stroke-dasharray="2.1 0.9" /></mask>
                    <g mask="url(#crans)" stroke-width="13">
                        <circle cx="60" cy="60" r="52" stroke="#D5DAE6" />
                        <circle cx="60" cy="60" r="52" stroke="#9CC41F" pathLength="100" stroke-dasharray="{{ min($partPubliee + $partProgrammee, 100) }} 200" />
                        <circle cx="60" cy="60" r="52" stroke="#2646D0" pathLength="100" stroke-dasharray="{{ $partPubliee }} 200" />
                    </g>
                </svg>
                <p class="absolute inset-0 grid place-content-center text-center">
                    <span class="text-3xl font-medium tracking-tight">{{ $partPubliee }} %</span>
                    <span class="text-[13px] text-app-muted">en ligne</span>
                </p>
            </div>
        </x-admin.card>

        {{-- Messages reçus, mois par mois --}}
        <x-admin.card title="Messages reçus" icon="chart" class="xl:col-span-6">
            <x-slot:actions>
                <span class="text-[13px] text-app-muted">12 derniers mois</span>
            </x-slot:actions>

            <p class="flex items-baseline gap-3">
                <span class="text-4xl font-medium tracking-tight">{{ collect($historique)->sum('messages') }}</span>
                @if ($variationMessages)
                    <span class="text-[13px] text-app-muted">{{ $variationMessages > 0 ? '↗ +' : '↘ ' }}{{ number_format($variationMessages, 0, ',', ' ') }} % ce mois-ci</span>
                @endif
            </p>

            <div class="mt-5 flex gap-3">
                <div class="flex h-44 w-6 flex-col justify-between text-right text-xs text-app-muted" aria-hidden="true">
                    <span class="-translate-y-1/2">{{ $sommet }}</span><span class="translate-y-1/2">0</span>
                </div>
                <div class="min-w-0 flex-1">
                    <div class="relative h-44 border-b border-neutral-200">
                        <div class="absolute inset-0" aria-hidden="true"
                             style="clip-path: polygon({{ $aire }}); background: repeating-linear-gradient(-45deg, #DCE2F8 0 5px, transparent 5px 11px);"></div>
                        <svg viewBox="0 0 100 100" preserveAspectRatio="none" class="absolute inset-0 h-full w-full overflow-visible" fill="none" aria-hidden="true">
                            <polyline points="{{ $trace }}" stroke="#2646D0" stroke-width="2" stroke-linejoin="round" vector-effect="non-scaling-stroke" />
                        </svg>
                        <div class="absolute inset-0 grid grid-cols-12" aria-hidden="true">
                            @foreach ($points as $point)
                                <div class="group relative">
                                    <span class="absolute inset-y-0 left-1/2 w-px bg-brand/40 opacity-0 group-hover:opacity-100"></span>
                                    <span class="absolute left-1/2 h-2.5 w-2.5 -translate-x-1/2 -translate-y-1/2 rounded-full border-2 border-white bg-brand" style="top: {{ $point['y'] }}%"></span>
                                    <span class="pointer-events-none absolute left-1/2 z-10 -translate-x-1/2 whitespace-nowrap rounded-lg bg-brand px-2.5 py-1 text-xs font-medium text-white opacity-0 group-hover:opacity-100"
                                          style="top: {{ $point['y'] > 30 ? 'calc('.$point['y'].'% - 2.4rem)' : 'calc('.$point['y'].'% + 0.9rem)' }}">{{ $point['valeur'] }} en {{ $point['mois'] }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                    <div class="mt-2 grid grid-cols-12 text-center text-[11px] text-app-muted sm:text-xs" aria-hidden="true">
                        @foreach ($points as $point)
                            <span @class(['flex justify-center whitespace-nowrap', 'invisible sm:visible' => $loop->odd])>{{ $point['mois'] }}</span>
                        @endforeach
                    </div>
                </div>
            </div>
        </x-admin.card>

        {{-- Messages à lire --}}
        <div class="grid gap-4 md:col-span-2 md:grid-cols-2 xl:col-span-3 xl:grid-cols-1">
            <a href="{{ route('admin.messages.index', ['statut' => 'new']) }}" class="group relative flex min-h-[11rem] flex-col justify-between overflow-hidden rounded-card bg-brand p-6 text-white">
                <svg class="absolute -bottom-14 -right-14 h-48 w-48" viewBox="0 0 120 120" fill="none" aria-hidden="true">
                    <circle cx="60" cy="60" r="54" stroke="#C8F04F" stroke-width="4" stroke-linecap="round" pathLength="120" stroke-dasharray="0 3" />
                    <circle cx="60" cy="60" r="44" stroke="#fff" stroke-opacity=".5" stroke-width="2" stroke-linecap="round" pathLength="120" stroke-dasharray="0 3" />
                </svg>
                <p class="relative flex items-center gap-2 text-sm"><span class="h-4 w-1.5 rounded-full bg-lime" aria-hidden="true"></span>Messages non lus</p>
                <p class="relative text-[56px] font-medium leading-none tracking-tight">{{ $nonLus }}</p>
                <p class="relative text-[13px] text-white/85 group-hover:underline">Ouvrir la messagerie</p>
            </a>

            <x-admin.card title="Messages traités" icon="check">
                <p class="text-4xl font-medium tracking-tight">{{ $partLue }} %</p>
                <p class="mt-2 text-[13px] text-app-muted">{{ $totalMessages - $nonLus }} lus sur {{ $totalMessages }}</p>
                <div class="mt-4 h-10 overflow-hidden rounded-xl bg-brand-soft" aria-hidden="true">
                    <div class="hachures h-full rounded-xl bg-brand" style="width: {{ $partLue }}%"></div>
                </div>
            </x-admin.card>
        </div>

        {{-- Chiffres clés --}}
        <div class="grid gap-4 sm:grid-cols-2 md:col-span-2 xl:col-span-12 xl:grid-cols-4">
            @foreach ($stats as $stat)
                <x-admin.stat :label="$stat['label']" :value="$stat['value']" :caption="$stat['caption']"
                              :icon="$stat['icon']" :trend="$stat['trend']" :href="$stat['route']" />
            @endforeach
        </div>

        {{-- Publications par mois --}}
        <x-admin.card title="Publications sur 12 mois" icon="star" class="md:col-span-2 xl:col-span-5">
            <div class="flex flex-wrap items-center gap-x-6 gap-y-2 text-[13px] text-app-muted">
                <span class="flex items-center gap-2"><span class="h-3 w-3 rounded bg-brand"></span>{{ $totalActualites }} actualité{{ $totalActualites > 1 ? 's' : '' }}</span>
                <span class="flex items-center gap-2"><span class="h-3 w-3 rounded bg-lime-deep"></span>{{ $totalFilieres }} filière{{ $totalFilieres > 1 ? 's' : '' }}</span>
            </div>

            {{-- Hauteurs calculées côté serveur ; le tableau porte les mêmes chiffres. --}}
            <div class="mt-5 grid h-56 grid-cols-12 items-end gap-1.5 border-b border-neutral-200 sm:gap-2.5" aria-hidden="true">
                @foreach ($historique as $mois)
                    <div class="group relative flex h-full items-end justify-center gap-0.5 rounded-t-lg hover:bg-app-field">
                        <span class="w-1/2 max-w-[16px] rounded-t-[4px] bg-brand" style="height: {{ round($mois['actualites'] / $maximum * 86, 1) }}%"></span>
                        <span class="w-1/2 max-w-[16px] rounded-t-[4px] bg-lime-deep" style="height: {{ round($mois['filieres'] / $maximum * 86, 1) }}%"></span>
                        <span @class([
                            'pointer-events-none absolute top-0 z-10 whitespace-nowrap rounded-lg bg-ink px-2.5 py-1.5 text-left text-xs leading-5 text-white opacity-0 group-hover:opacity-100',
                            'left-0' => $loop->index < 3, 'right-0' => $loop->index > 8, 'left-1/2 -translate-x-1/2' => $loop->index >= 3 && $loop->index <= 8,
                        ])>{{ $mois['actualites'] }} actualité(s)<br>{{ $mois['filieres'] }} filière(s)</span>
                    </div>
                @endforeach
            </div>
            <div class="mt-2 grid grid-cols-12 gap-1.5 text-center text-[11px] text-app-muted sm:gap-2.5" aria-hidden="true">
                @foreach ($historique as $mois)
                    <span @class(['flex justify-center whitespace-nowrap', 'invisible sm:visible' => $loop->odd])>{{ $mois['mois'] }}</span>
                @endforeach
            </div>

            <div class="sr-only"><table>
                <caption>Publications et messages par mois sur les douze derniers mois</caption>
                <thead><tr><th>Mois</th><th>Actualités</th><th>Filières</th><th>Messages</th></tr></thead>
                <tbody>
                    @foreach ($historique as $mois)
                        <tr><td>{{ $mois['mois'] }}</td><td>{{ $mois['actualites'] }}</td><td>{{ $mois['filieres'] }}</td><td>{{ $mois['messages'] }}</td></tr>
                    @endforeach
                </tbody>
            </table></div>
        </x-admin.card>

        <x-admin.card title="Calendrier des parutions" icon="calendar" class="xl:col-span-4">
            <x-slot:actions>
                <span class="text-[13px] capitalize text-app-muted">{{ $calendrier['mois'] }}</span>
            </x-slot:actions>

                <table class="w-full table-fixed border-collapse">
                    <caption class="sr-only">Publications du mois en cours, par jour</caption>
                    <thead>
                        <tr>
                            @foreach (['Dim', 'Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam'] as $jour)
                                <th scope="col" class="pb-2 text-center text-xs font-normal text-app-muted">{{ $jour }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($calendrier['semaines'] as $semaine)
                            <tr>
                                @foreach ($semaine as $case)
                                    <td class="p-1 text-center">
                                        @if ($case['jour'])
                                            <span @class([
                                                'mx-auto grid aspect-square w-full max-w-[44px] place-items-center rounded-[10px] text-[13px]',
                                                'bg-app-field text-ink-muted' => $case['publications'] === 0,
                                                'bg-[#B9C5F5] font-medium text-brand-navy' => $case['publications'] === 1,
                                                'bg-brand font-medium text-white' => $case['publications'] === 2,
                                                'bg-brand-navy font-medium text-white' => $case['publications'] > 2,
                                                'font-semibold ring-2 ring-lime-deep ring-offset-2' => $case['aujourdhui'],
                                            ])
                                            @if ($case['publications'] > 0) title="{{ $case['publications'] }} publication(s)" @endif>
                                                {{ $case['jour'] }}
                                                @if ($case['publications'] > 0)
                                                    <span class="sr-only">, {{ $case['publications'] }} publication(s)</span>
                                                @endif
                                            </span>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
        </x-admin.card>

        {{-- Parutions programmées --}}
        <section class="relative flex flex-col overflow-hidden rounded-card bg-gradient-to-b from-brand-navy to-brand p-6 text-white xl:col-span-3">
            <div class="hachures absolute inset-x-0 bottom-0 h-1/3" aria-hidden="true"></div>
            <h2 class="relative text-[22px] font-medium leading-tight">Parutions programmées</h2>

            <div class="relative mt-5 flex-1">
                @forelse ($aVenir as $article)
                    <a href="{{ route('admin.posts.edit', $article) }}" class="group flex items-center gap-3 py-2.5">
                        <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-lime text-sm font-semibold text-lime-ink">{{ $article->published_at->format('d') }}</span>
                        <span class="min-w-0">
                            <span class="block truncate text-sm font-medium group-hover:underline">{{ $article->title }}</span>
                            <span class="block text-[13px] text-white/80">{{ $article->published_at->translatedFormat('d F, H:i') }}</span>
                        </span>
                    </a>
                @empty
                    <p class="text-sm leading-relaxed text-white/85">Aucune parution programmée. Donnez une date future à une actualité : elle paraîtra toute seule.</p>
                @endforelse
            </div>

            <a href="{{ route('admin.posts.create') }}" class="at-btn-base relative mt-6 self-start bg-lime text-lime-ink hover:bg-white">Nouvelle actualité</a>
        </section>
    </div>

    <div class="mt-4 grid gap-4 lg:grid-cols-2">
        <x-admin.card title="Derniers messages" icon="mail" body-class="pb-3">
            <x-slot:actions>
                <x-admin.button variant="secondary" :href="route('admin.messages.index')">Tout voir</x-admin.button>
            </x-slot:actions>

            @forelse ($latestMessages as $message)
                <a href="{{ route('admin.messages.index') }}" class="flex items-start justify-between gap-4 border-b border-app-line px-6 py-3.5 last:border-b-0 hover:bg-app-field">
                    <div class="min-w-0">
                        <p class="truncate text-sm font-medium">{{ $message->name }}</p>
                        <p class="truncate text-[13px] text-app-muted">{{ $message->subject ?: 'Sans sujet' }}</p>
                        <p class="mt-1 text-xs text-app-muted">{{ $message->created_at->diffForHumans() }}</p>
                    </div>
                    <x-admin.status-pill :status="$message->status" />
                </a>
            @empty
                <p class="px-6 py-10 text-center text-[13px] text-app-muted">Aucun message reçu pour le moment.</p>
            @endforelse
        </x-admin.card>

        <x-admin.card title="Filières en brouillon" icon="layers" body-class="pb-3">
            <x-slot:actions>
                <x-admin.button variant="secondary" :href="route('admin.projects.index')">Tout voir</x-admin.button>
            </x-slot:actions>

            @forelse ($draftProjects as $project)
                <a href="{{ route('admin.projects.edit', $project) }}"
                   class="group flex items-center justify-between gap-4 border-b border-app-line px-6 py-3.5 last:border-b-0 hover:bg-app-field">
                    <div class="min-w-0">
                        <p class="truncate text-sm font-medium group-hover:text-brand">{{ $project->title }}</p>
                        <p class="text-xs text-app-muted">Modifié {{ $project->updated_at->diffForHumans() }}</p>
                    </div>
                    <span aria-hidden="true" class="shrink-0 text-app-muted group-hover:text-brand">&rarr;</span>
                </a>
            @empty
                <p class="px-6 py-10 text-center text-[13px] text-app-muted">Aucune filière en brouillon.</p>
            @endforelse
        </x-admin.card>
    </div>
</div>
