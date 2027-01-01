@props([
    'label',
    'value',
    'caption' => null,
    'icon' => 'layers',
    'trend' => null,
    'href' => null,
])

@php
    // Une variation nulle n'est pas une information : on n'affiche la pastille
    // que lorsqu'il y a réellement eu un mouvement.
    $variation = is_numeric($trend) ? (float) $trend : null;
    $enHausse = $variation !== null && $variation > 0;
    $balise = $href ? 'a' : 'div';
@endphp

<{{ $balise }}
    @if ($href) href="{{ $href }}" @endif
    {{ $attributes->class(['group block rounded-card bg-app-card p-5']) }}
>
    <div class="flex items-center justify-between gap-3">
        <p class="text-sm text-app-muted">{{ $label }}</p>

        @if ($href)
            <span class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-app-field text-ink transition-colors group-hover:bg-brand group-hover:text-white">
                <x-admin.icon name="arrow" class="h-4 w-4" />
            </span>
        @endif
    </div>

    <div class="mt-3 flex items-center gap-3">
        <x-admin.icon :name="$icon" class="h-7 w-7 shrink-0" />
        <p class="text-[32px] font-medium leading-none tracking-tight">{{ $value }}</p>

        @if ($variation !== null && $variation != 0)
            <span @class([
                'inline-flex shrink-0 items-center gap-1 rounded-full px-2 py-0.5 text-xs font-medium',
                'bg-lime text-lime-ink' => $enHausse,
                'bg-trend-down-bg text-red-700' => ! $enHausse,
            ])>
                <span aria-hidden="true">{{ $enHausse ? '↗' : '↘' }}</span>
                {{ number_format(abs($variation), 0, ',', ' ') }} %
                <span class="sr-only">{{ $enHausse ? 'en hausse' : 'en baisse' }} par rapport au mois précédent</span>
            </span>
        @endif
    </div>

    @if ($caption)
        <p class="mt-3 truncate text-[13px] text-app-muted">{{ $caption }}</p>
    @endif
</{{ $balise }}>
