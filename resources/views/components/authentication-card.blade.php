@props(['logo', 'title' => null])

<main class="grid min-h-screen place-items-center p-3 sm:p-6">
    <div class="grid w-full max-w-5xl overflow-hidden rounded-panel bg-app-card p-3 lg:min-h-[640px] lg:grid-cols-2">
        <div class="flex flex-col px-5 py-6 sm:px-10 sm:py-8">
            {{ $logo }}

            <div class="my-auto w-full max-w-sm self-center py-10">
                @if ($title)
                    <h1 class="mb-8 text-3xl font-semibold">{{ $title }}</h1>
                @endif

                {{ $slot }}
            </div>
        </div>

        <aside class="relative hidden overflow-hidden rounded-[1.5rem] bg-gradient-to-b from-brand-navy to-brand p-10 text-white lg:flex lg:flex-col lg:justify-between">
            <div class="hachures absolute inset-x-0 bottom-0 h-2/5" aria-hidden="true"></div>
            <svg class="absolute -bottom-24 -right-24 h-[26rem] w-[26rem]" viewBox="0 0 200 200" fill="none" aria-hidden="true">
                <circle cx="100" cy="100" r="92" stroke="#C8F04F" stroke-width="7" stroke-dasharray="4 5.63" />
                <circle cx="100" cy="100" r="74" stroke="#fff" stroke-opacity=".55" stroke-width="2.4" stroke-linecap="round" stroke-dasharray="0 6.64" />
            </svg>

            <div class="relative">
                <p class="max-w-xs text-[34px] font-medium leading-[1.15] tracking-tight">L’espace d’administration de l’ESCAT</p>
                <p class="mt-5 max-w-xs text-[15px] leading-relaxed text-white/85">Filières, actualités, équipe et messages reçus, au même endroit.</p>
            </div>
        </aside>
    </div>
</main>
