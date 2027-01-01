@props([
    'title' => null,
    'icon' => null,
    'actions' => null,
    'bodyClass' => null,
])

{{-- Carte blanche très arrondie, sans filet : le fond gris suffit à la détacher. --}}
<section {{ $attributes->class(['overflow-hidden rounded-card bg-app-card']) }}>
    @if ($title || $actions)
        <header class="flex flex-wrap items-center justify-between gap-3 px-6 pb-4 pt-5">
            @if ($title)
                <h2 class="flex items-center gap-2 text-base font-semibold">
                    @if ($icon)<x-admin.icon :name="$icon" class="h-5 w-5" />@endif
                    {{ $title }}
                </h2>
            @endif

            @if ($actions)
                <div class="flex items-center gap-2">{{ $actions }}</div>
            @endif
        </header>
    @endif

    <div class="{{ $bodyClass ?? ($title || $actions ? 'px-6 pb-6' : 'p-6') }}">
        {{ $slot }}
    </div>
</section>
