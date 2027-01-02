@php
    use App\Http\Middleware\EnsureAdminsUseTwoFactor;
    use App\Http\Middleware\RestrictBackOfficeToKnownIps;
    use App\Models\ContactMessage;

    $utilisateur = auth()->user();

    // Le profil s'ouvre à tout compte connecté ; le menu, à ceux que les filtres
    // du back-office (rôle, adresse IP, second facteur) laisseraient entrer.
    $accede = $utilisateur->canAccessAdminPanel()
        && RestrictBackOfficeToKnownIps::allows(request())
        && ! EnsureAdminsUseTwoFactor::blocks(request());
    $unread = $accede ? ContactMessage::query()->unread()->count() : 0;

    $liens = $accede ? [
        ['route' => 'admin.dashboard', 'label' => 'Vue d’ensemble', 'match' => 'admin.dashboard', 'icon' => 'gauge'],
        ['route' => 'admin.projects.index', 'label' => 'Filières', 'match' => 'admin.projects.*', 'icon' => 'layers'],
        ['route' => 'admin.posts.index', 'label' => 'Actualités', 'match' => 'admin.posts.*', 'icon' => 'news'],
        ['route' => 'admin.team.index', 'label' => 'Équipe', 'match' => 'admin.team.*', 'icon' => 'users'],
        ['route' => 'admin.testimonials.index', 'label' => 'Témoignages', 'match' => 'admin.testimonials.*', 'icon' => 'quote'],
        ['route' => 'admin.pages.index', 'label' => 'En-têtes', 'match' => 'admin.pages.*', 'icon' => 'heading'],
        ['route' => 'admin.messages.index', 'label' => 'Messages', 'match' => 'admin.messages.*', 'icon' => 'mail', 'badge' => true],
        ['route' => 'admin.newsletter.index', 'label' => 'Abonnés', 'match' => 'admin.newsletter.*', 'icon' => 'bell'],
    ] : [];

    $bouton = 'relative grid h-11 w-11 shrink-0 place-items-center rounded-full bg-app-field text-ink transition-colors hover:bg-brand hover:text-white';
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">

    <title>{{ $title ?? 'Administration' }} - {{ config('app.name') }}</title>

    <x-admin.head-assets />
</head>
<body class="bg-app-bg text-app-text antialiased lg:bg-app-frame"
      x-data="{ menu: false, recherche: false, nonLus: {{ $unread }} }"
      x-on:unread-updated.window="nonLus = $event.detail.count"
      x-on:keydown.escape.window="menu = false; recherche = false">

    <div class="mx-auto min-h-screen max-w-[1680px] p-3 lg:p-5">
        <div class="lg:min-h-[calc(100vh-2.5rem)] lg:rounded-panel lg:bg-app-bg lg:p-4">
            <header class="sticky top-3 z-30 mb-5 rounded-[1.75rem] bg-white p-2 lg:top-4">
                <div class="flex items-center gap-2">
                    <a href="{{ $accede ? route('admin.dashboard') : route('home') }}" class="flex shrink-0 items-center gap-2.5 rounded-full pr-3" aria-label="{{ config('app.name') }}, accueil">
                        <span class="grid h-11 w-11 place-items-center rounded-full bg-app-field">
                            <img src="{{ asset('assets/imgs/template/logo/favicon-192.png') }}" alt="" class="h-7 w-7 object-contain">
                        </span>
                        <span class="font-semibold tracking-tight xl:hidden">{{ config('app.name') }}</span>
                    </a>

                    <nav class="hidden items-center xl:flex" aria-label="Navigation du back-office">
                        @foreach ($liens as $lien)
                            @php $actif = request()->routeIs($lien['match']); @endphp
                            <a href="{{ route($lien['route']) }}"
                               @class([
                                   'flex items-center gap-1.5 whitespace-nowrap rounded-full px-3 py-2.5 text-sm transition-colors 2xl:px-4',
                                   'bg-brand-soft font-semibold text-brand' => $actif,
                                   'text-ink-muted hover:text-ink' => ! $actif,
                               ])
                               @if ($actif) aria-current="page" @endif>
                                {{ $lien['label'] }}
                                @if ($lien['badge'] ?? false)
                                    <span x-cloak x-show="nonLus > 0" x-text="nonLus" class="rounded-full bg-brand px-1.5 text-[11px] font-semibold leading-[18px] text-white">{{ $unread }}</span>
                                @endif
                            </a>
                        @endforeach
                    </nav>

                    <div class="ml-auto flex items-center gap-2">
                        @if ($accede)
                            <a href="{{ route('admin.messages.index') }}" class="hidden h-11 items-center gap-2.5 whitespace-nowrap rounded-full bg-app-field pl-2 pr-4 text-sm font-medium transition-colors hover:text-brand sm:flex"
                               aria-label="Messages non lus">
                                <span class="relative grid h-7 w-7 place-items-center rounded-full bg-white">
                                    <x-admin.icon name="bell" class="h-4 w-4 text-brand" />
                                    <span x-cloak x-show="nonLus > 0" class="absolute right-0 top-0 h-2 w-2 rounded-full bg-red-600"></span>
                                </span>
                                <span class="first-letter:uppercase">{{ now()->translatedFormat('D j M') }}</span>
                            </a>

                            <button type="button" class="{{ $bouton }}" x-on:click="recherche = ! recherche; if (recherche) $nextTick(() => $refs.recherche.focus())"
                                    :aria-expanded="recherche" aria-label="Rechercher">
                                <x-admin.icon name="search" class="h-[18px] w-[18px]" />
                            </button>
                        @endif

                        <a href="{{ route('home') }}" target="_blank" rel="noopener" class="{{ $bouton }} !hidden sm:!grid" title="Voir le site" aria-label="Voir le site public">
                            <x-admin.icon name="external" class="h-[18px] w-[18px]" />
                        </a>

                        <x-dropdown align="right" width="60" content-classes="bg-white p-2 !rounded-2xl" dropdown-classes="!rounded-2xl">
                            <x-slot:trigger>
                                <button type="button" class="grid h-11 w-11 place-items-center rounded-full border-2 border-lime-deep bg-brand-navy text-sm font-semibold text-white" aria-label="Mon compte">
                                    {{ \Illuminate\Support\Str::of($utilisateur->name)->substr(0, 1)->upper() }}
                                </button>
                            </x-slot:trigger>
                            <x-slot:content>
                                <div class="px-3 pb-3 pt-2">
                                    <p class="truncate text-sm font-semibold">{{ $utilisateur->name }}</p>
                                    <p class="truncate text-[13px] text-app-muted">{{ $utilisateur->email }}</p>
                                </div>
                                <a href="{{ route('profile.show') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm hover:bg-app-field">
                                    <x-admin.icon name="user" class="h-[18px] w-[18px]" /> Mon profil
                                </a>
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" class="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-sm hover:bg-red-50 hover:text-red-700">
                                        <x-admin.icon name="logout" class="h-[18px] w-[18px]" /> Déconnexion
                                    </button>
                                </form>
                            </x-slot:content>
                        </x-dropdown>

                        @if ($accede)
                            <button type="button" class="{{ $bouton }} xl:!hidden" x-on:click="menu = ! menu" :aria-expanded="menu" aria-controls="menu-admin" aria-label="Ouvrir ou fermer le menu">
                                <x-admin.icon name="menu" class="h-5 w-5" x-show="! menu" />
                                <x-admin.icon name="close" class="h-5 w-5" x-cloak x-show="menu" />
                            </button>
                        @endif
                    </div>
                </div>

                @if ($accede)
                    <form x-cloak x-show="recherche" x-transition.opacity action="{{ route('admin.search') }}" method="GET" role="search" class="px-1 pb-1 pt-3">
                        <label for="recherche-admin" class="sr-only">Rechercher dans le back-office</label>
                        <input id="recherche-admin" x-ref="recherche" type="search" name="q" value="{{ request()->routeIs('admin.search') ? request('q') : '' }}"
                               placeholder="Une filière, une actualité, un message…" autocomplete="off"
                               class="w-full rounded-full border-transparent bg-app-field px-5 py-3 text-sm placeholder:text-app-muted focus:border-brand focus:bg-white focus:ring-0">
                    </form>

                    <nav id="menu-admin" x-cloak x-show="menu" x-transition.opacity class="grid max-h-[70vh] gap-1 overflow-y-auto pt-3 sm:grid-cols-2 xl:!hidden" aria-label="Menu">
                        @foreach ($liens as $lien)
                            @php $actif = request()->routeIs($lien['match']); @endphp
                            <a href="{{ route($lien['route']) }}"
                               @class([
                                   'flex items-center gap-3 rounded-2xl px-4 py-3 text-[15px]',
                                   'bg-brand-soft font-semibold text-brand' => $actif,
                                   'hover:bg-app-field' => ! $actif,
                               ])
                               @if ($actif) aria-current="page" @endif>
                                <x-admin.icon :name="$lien['icon']" class="h-5 w-5 shrink-0" />
                                <span class="flex-1">{{ $lien['label'] }}</span>
                                @if ($lien['badge'] ?? false)
                                    <span x-show="nonLus > 0" x-text="nonLus" class="rounded-full bg-brand px-2 text-xs font-semibold leading-5 text-white">{{ $unread }}</span>
                                @endif
                            </a>
                        @endforeach
                    </nav>
                @endif
            </header>

            <main class="min-w-0">
                @if (is_string(session('flash')))
                    <p role="status" class="mb-5 rounded-card bg-lime/60 px-6 py-4 text-sm text-lime-ink">{{ session('flash') }}</p>
                @endif

                @isset($header)
                    <div class="mb-6 px-1">{{ $header }}</div>
                @endisset

                {{ $slot }}
            </main>
        </div>
    </div>

    <x-admin.toast />
    <x-admin.confirm-dialog />

    @stack('modals')

    @livewireScripts
</body>
</html>
