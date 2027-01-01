@props(['variant' => 'primary', 'href' => null])

@php
    $styles = [
        'primary' => 'bg-brand text-white hover:bg-brand-dark',
        'secondary' => 'border border-app-line bg-white text-ink hover:border-brand hover:text-brand',
        'danger' => 'bg-red-50 text-red-700 hover:bg-red-600 hover:text-white',
        'ghost' => 'text-ink-muted hover:bg-white hover:text-ink',
    ];

    $classes = 'at-btn-base '.($styles[$variant] ?? $styles['primary']);
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>{{ $slot }}</a>
@else
    <button {{ $attributes->class($classes)->merge(['type' => 'button']) }}>{{ $slot }}</button>
@endif
