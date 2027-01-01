@php
    $teintes = ['bg-brand-soft text-brand', 'bg-lime/60 text-lime-ink', 'bg-tile-violet text-[#4B3FB0]', 'bg-tile-cyan text-[#06695B]'];
    $initiale = fn ($message): string => \Illuminate\Support\Str::of($message->name)->substr(0, 1)->upper()->toString();
    $teinte = fn ($message): string => $teintes[crc32($message->email) % count($teintes)];
    $action = 'grid h-10 w-10 place-items-center rounded-full text-ink-muted transition-colors hover:bg-app-field hover:text-ink disabled:pointer-events-none disabled:opacity-30';
@endphp

{{--
    Trois colonnes : dossiers, liste, lecture. Sur téléphone, les dossiers
    défilent en haut et la lecture remplace la liste.
--}}
<div class="grid overflow-hidden rounded-card bg-white lg:h-[calc(100vh-9.5rem)] lg:min-h-[560px] lg:grid-cols-[minmax(290px,350px)_1fr] xl:grid-cols-[225px_320px_1fr] 2xl:grid-cols-[230px_380px_1fr]">
    <h1 class="sr-only">Messages</h1>

    {{-- Dossiers --}}
    <nav @class([
            'defilement-fin flex gap-1 overflow-x-auto border-b border-app-line bg-white p-3 lg:col-span-2 xl:col-span-1 xl:flex-col xl:overflow-visible xl:border-b-0 xl:border-r xl:bg-[#F8F9FC] xl:p-4',
            'hidden lg:flex' => $opened,
        ]) aria-label="Dossiers">
        @if ($unreadCount > 0)
            <button type="button" wire:click="markEverythingRead" class="at-btn-base order-last ml-auto shrink-0 bg-brand !rounded-xl !gap-2 !px-3 text-white xl:!text-[13px] hover:bg-brand-dark xl:order-first xl:mb-4 xl:ml-0 xl:w-full">
                <x-admin.icon name="check" class="h-4 w-4 shrink-0" />
                Tout marquer comme lu
            </button>
        @endif

        @foreach ($folders as $folder)
            @php $actif = $status === $folder['status'] && ! $sender; @endphp
            <button type="button" wire:key="dossier-{{ $folder['status'] ?: 'tous' }}" wire:click="showFolder('{{ $folder['status'] }}')"
                    @class([
                        'flex shrink-0 items-center gap-3 whitespace-nowrap rounded-xl px-3.5 py-2.5 text-left text-sm transition-colors',
                        'bg-brand-soft font-semibold text-brand xl:bg-white xl:text-ink xl:shadow-sm' => $actif,
                        'text-ink-muted hover:bg-app-field hover:text-ink' => ! $actif,
                    ])
                    @if ($actif) aria-current="true" @endif>
                <x-admin.icon :name="$folder['icon']" class="h-[18px] w-[18px] shrink-0" />
                <span class="xl:flex-1">{{ $folder['label'] }}</span>
                @if ($folder['status'] === 'new' && $folder['count'] > 0)
                    <span class="rounded-md bg-red-600 px-1.5 text-xs font-semibold leading-5 text-white">{{ $folder['count'] }}</span>
                @else
                    <span class="text-[13px] font-normal text-ink-muted">{{ $folder['count'] }}</span>
                @endif
            </button>
        @endforeach
    </nav>

    {{-- Liste --}}
    <section @class(['flex min-h-0 min-w-0 flex-col lg:border-r lg:border-app-line', 'hidden lg:flex' => $opened]) aria-label="Liste des messages">
        <div class="space-y-3 px-5 pb-3 pt-5">
            <div>
                <h2 class="text-lg font-semibold">{{ $sender ? 'Un seul expéditeur' : ($status === '' ? 'Tous les messages' : collect($folders)->firstWhere('status', $status)['label'] ?? 'Messages') }}</h2>
                <p class="text-[13px] text-ink-muted">{{ $messages->total() }} message{{ $messages->total() > 1 ? 's' : '' }} · {{ $unreadCount }} non lu{{ $unreadCount > 1 ? 's' : '' }}</p>
            </div>

            <div class="relative">
                <label for="recherche-message" class="sr-only">Rechercher un message</label>
                <x-admin.icon name="search" class="pointer-events-none absolute left-4 top-1/2 h-[18px] w-[18px] -translate-y-1/2" />
                <input id="recherche-message" type="search" wire:model.live.debounce.300ms="search" placeholder="Rechercher" autocomplete="off"
                       class="w-full rounded-xl border-transparent bg-app-field py-3 pl-11 pr-4 text-sm placeholder:text-ink-muted focus:border-brand focus:bg-white focus:ring-0">
            </div>

            @if ($sender)
                <div class="rounded-xl bg-brand-soft px-4 py-3 text-[13px] leading-relaxed">
                    <p class="break-words"><strong class="font-semibold">{{ $sender['email'] }}</strong>@if ($sender['ip']) ou même connexion ({{ $sender['ip'] }})@endif. Une connexion peut être partagée par plusieurs personnes.</p>
                    <button type="button" wire:click="showEveryone" class="mt-1 font-medium text-brand hover:underline">Voir tous les messages</button>
                </div>
            @endif

            @if ($messages->isNotEmpty())
                <div class="flex min-h-[2.5rem] items-center justify-between gap-2">
                    <label class="flex cursor-pointer items-center gap-3 text-[13px] text-ink-muted">
                        <input type="checkbox" wire:click="togglePage" wire:key="tout-{{ $isPageSelected ? 'oui' : 'non' }}" @checked($isPageSelected)
                               class="h-[18px] w-[18px] rounded-[5px] border-neutral-300 text-brand focus:ring-brand">
                        {{ $selectedCount > 0 ? $selectedCount.' sélectionné'.($selectedCount > 1 ? 's' : '') : 'Tout sélectionner' }}
                    </label>

                    @if ($selectedCount > 0)
                        <div class="flex items-center gap-1">
                            <button type="button" wire:click="markSelectedRead" class="{{ $action }}" title="Marquer comme lu" aria-label="Marquer la sélection comme lue">
                                <x-admin.icon name="check" />
                            </button>
                            <button type="button" wire:click="deleteSelected" class="{{ $action }} hover:!bg-red-50 hover:!text-red-700" title="Supprimer" aria-label="Supprimer la sélection"
                                    wire:confirm="Supprimer {{ $selectedCount > 1 ? 'ces '.$selectedCount.' messages' : 'ce message' }} ?|Cette action est définitive.">
                                <x-admin.icon name="trash" />
                            </button>
                        </div>
                    @endif
                </div>
            @endif
        </div>

        @if ($messages->isEmpty())
            <p class="px-5 py-16 text-center text-sm text-ink-muted">{{ trim($search) !== '' ? 'Aucun message ne correspond à cette recherche.' : 'Aucun message dans ce dossier.' }}</p>
        @else
            <ul class="defilement-fin min-h-0 flex-1 divide-y divide-app-line overflow-y-auto border-t border-app-line">
                @foreach ($messages as $message)
                    @php $nouveau = $message->status === 'new'; $ouvert = $openId === $message->id; @endphp
                    <li wire:key="message-{{ $message->id }}" @class(['group relative flex', 'bg-brand-soft/60' => $ouvert, 'hover:bg-app-field/70' => ! $ouvert])>
                        @if ($ouvert)<span class="absolute inset-y-0 left-0 w-[3px] bg-brand" aria-hidden="true"></span>@endif

                        <label class="flex cursor-pointer items-start py-5 pl-5 pr-3">
                            <span class="sr-only">Sélectionner le message de {{ $message->name }}</span>
                            <input type="checkbox" value="{{ $message->id }}" wire:model.live="selected"
                                   class="h-[18px] w-[18px] rounded-[5px] border-neutral-300 text-brand focus:ring-brand">
                        </label>

                        <button type="button" wire:click="open({{ $message->id }})" class="min-w-0 flex-1 py-4 pr-5 text-left" @if ($ouvert) aria-current="true" @endif>
                            <span class="flex items-baseline justify-between gap-3">
                                <span @class(['flex min-w-0 items-center gap-2 text-[15px]', 'font-semibold' => $nouveau, 'font-medium text-ink/80' => ! $nouveau])>
                                    @if ($nouveau)<span class="h-1.5 w-1.5 shrink-0 rounded-full bg-brand" aria-hidden="true"></span><span class="sr-only">Nouveau :</span>@endif
                                    <span class="truncate">{{ $message->subject ?: 'Sans sujet' }}</span>
                                </span>
                                <time class="shrink-0 text-xs text-ink-muted" datetime="{{ $message->created_at->toIso8601String() }}">{{ $message->created_at->isToday() ? $message->created_at->format('H:i') : $message->created_at->translatedFormat('j M') }}</time>
                            </span>
                            <span class="mt-1 block truncate text-sm text-ink/80">{{ $message->name }}</span>
                            <span class="mt-1 line-clamp-2 text-[13px] leading-5 text-ink-muted">{{ $message->message }}</span>
                            @if (in_array($message->status, ['replied', 'archived'], true))
                                <span class="mt-2 block"><x-admin.status-pill :status="$message->status" /></span>
                            @endif
                        </button>

                        {{-- Sans ouvrir : visible au survol, ou toujours sur écran tactile. --}}
                        <div class="flex flex-col justify-center pr-2 lg:absolute lg:bottom-2 lg:right-2 lg:flex-row lg:rounded-full lg:bg-white lg:p-0.5 lg:[@media(hover:hover)]:opacity-0 lg:shadow-md lg:focus-within:opacity-100 lg:group-hover:opacity-100">
                            @if ($nouveau)
                                <button type="button" wire:click="markRead({{ $message->id }})" class="{{ $action }} lg:!h-8 lg:!w-8" title="Marquer comme lu" aria-label="Marquer comme lu le message de {{ $message->name }}">
                                    <x-admin.icon name="check" class="h-[18px] w-[18px]" />
                                </button>
                            @endif
                            <button type="button" wire:click="delete({{ $message->id }})" class="{{ $action }} hover:!bg-red-50 hover:!text-red-700 lg:!h-8 lg:!w-8" title="Supprimer" aria-label="Supprimer le message de {{ $message->name }}"
                                    wire:confirm="Supprimer ce message ?|Cette action est définitive.">
                                <x-admin.icon name="trash" class="h-[18px] w-[18px]" />
                            </button>
                        </div>
                    </li>
                @endforeach
            </ul>

            @if ($messages->hasPages())
                <div class="flex items-center justify-between border-t border-app-line px-4 py-2 text-[13px] text-ink-muted">
                    <button type="button" wire:click="previousPage" class="{{ $action }}" @disabled($messages->onFirstPage()) aria-label="Page précédente"><x-admin.icon name="left" /></button>
                    Page {{ $messages->currentPage() }} sur {{ $messages->lastPage() }}
                    <button type="button" wire:click="nextPage" class="{{ $action }}" @disabled(! $messages->hasMorePages()) aria-label="Page suivante"><x-admin.icon name="right" /></button>
                </div>
            @endif
        @endif
    </section>

    {{-- Lecture --}}
    <section @class(['min-h-0 min-w-0 flex-col', 'flex' => $opened, 'hidden lg:flex' => ! $opened]) aria-label="Message ouvert">
        @if ($opened)
            <div class="flex items-center justify-between gap-2 border-b border-app-line px-3 py-2.5 sm:px-5">
                <button type="button" wire:click="close" class="{{ $action }}" aria-label="Fermer le message"><x-admin.icon name="left" /></button>

                <div class="flex items-center gap-1">
                    <button type="button" @if ($newerId) wire:click="open({{ $newerId }})" @else disabled @endif class="{{ $action }}" title="Plus récent" aria-label="Message plus récent"><x-admin.icon name="left" class="h-4 w-4" /></button>
                    @if ($position)<span class="whitespace-nowrap text-[13px] text-ink-muted">{{ $position }} sur {{ $messages->total() }}</span>@endif
                    <button type="button" @if ($olderId) wire:click="open({{ $olderId }})" @else disabled @endif class="{{ $action }}" title="Plus ancien" aria-label="Message plus ancien"><x-admin.icon name="right" class="h-4 w-4" /></button>
                </div>

                <div class="flex items-center gap-1">
                    <button type="button" wire:click="setStatus({{ $opened->id }}, 'new')" class="{{ $action }}" title="Remettre en non lu" aria-label="Remettre en non lu"><x-admin.icon name="mail" /></button>
                    @if ($opened->status === 'archived')
                        <button type="button" wire:click="setStatus({{ $opened->id }}, 'read')" class="{{ $action }}" title="Sortir des archives" aria-label="Sortir des archives"><x-admin.icon name="inbox" /></button>
                    @else
                        <button type="button" wire:click="setStatus({{ $opened->id }}, 'archived')" class="{{ $action }}" title="Archiver" aria-label="Archiver"><x-admin.icon name="archive" /></button>
                    @endif
                    <button type="button" wire:click="delete({{ $opened->id }})" wire:confirm="Supprimer ce message ?|Cette action est définitive." class="{{ $action }} hover:!bg-red-50 hover:!text-red-700" title="Supprimer" aria-label="Supprimer"><x-admin.icon name="trash" /></button>
                </div>
            </div>

            <article wire:key="lecture-{{ $opened->id }}" class="defilement-fin min-h-0 flex-1 overflow-y-auto px-5 py-6 sm:px-8">
                <header class="flex flex-wrap items-start gap-4 border-b border-app-line pb-5">
                    <span class="grid h-12 w-12 shrink-0 place-items-center rounded-full text-lg font-semibold {{ $teinte($opened) }}" aria-hidden="true">{{ $initiale($opened) }}</span>
                    <div class="min-w-0 flex-1">
                        <p class="text-[17px] font-semibold">{{ $opened->name }}</p>
                        <p class="break-all text-[13px] text-ink-muted">{{ $opened->email }}@if ($opened->phone) · {{ $opened->phone }}@endif</p>
                    </div>
                    <div class="flex basis-full items-center justify-between gap-3 sm:basis-auto">
                        <time class="text-[13px] text-ink-muted" datetime="{{ $opened->created_at->toIso8601String() }}">{{ $opened->created_at->translatedFormat('j F Y, H:i') }}</time>
                        <x-admin.status-pill :status="$opened->status" />
                    </div>
                </header>

                <h2 class="mt-6 text-xl font-semibold">{{ $opened->subject ?: 'Sans sujet' }}</h2>
                <p class="mt-4 max-w-[70ch] whitespace-pre-line break-words text-[15px] leading-7 text-ink/85">{{ $opened->message }}</p>

                <div class="mt-8 flex flex-wrap items-center gap-3">
                    <x-admin.button :href="'mailto:'.$opened->email.'?subject='.rawurlencode('Re : '.($opened->subject ?: 'votre message'))">
                        <x-admin.icon name="reply" class="h-[18px] w-[18px]" /> Répondre par e-mail
                    </x-admin.button>
                    @if ($opened->status !== 'replied')
                        <x-admin.button variant="secondary" wire:click="setStatus({{ $opened->id }}, 'replied')">Marquer comme répondu</x-admin.button>
                    @endif
                </div>

                <dl class="mt-10 flex flex-wrap items-center justify-between gap-4 rounded-2xl bg-app-field px-5 py-4 text-[13px]">
                    <div>
                        <dt class="text-ink-muted">Adresse IP</dt>
                        <dd class="mt-0.5 font-medium">{{ $opened->ip_address ?? 'Inconnue' }}</dd>
                    </div>
                    <div>
                        <dt class="text-ink-muted">Messages de cet expéditeur</dt>
                        <dd class="mt-0.5 font-medium">{{ $sameSenderCount }}</dd>
                    </div>
                    @if (! $sender && $sameSenderCount > 1)
                        <x-admin.button variant="secondary" wire:click="showSender({{ $opened->id }})">Voir tous ses messages</x-admin.button>
                    @endif
                </dl>
            </article>
        @else
            <div class="m-auto max-w-xs px-6 text-center">
                <span class="mx-auto grid h-16 w-16 place-items-center rounded-full bg-brand-soft text-brand"><x-admin.icon name="mail" class="h-7 w-7" /></span>
                <p class="mt-5 font-semibold">Choisissez un message</p>
                <p class="mt-1 text-sm text-ink-muted">Il s’ouvrira ici et sera marqué comme lu.</p>
            </div>
        @endif
    </section>
</div>
