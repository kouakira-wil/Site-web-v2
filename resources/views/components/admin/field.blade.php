@props([
    'label',
    'for' => null,
    'hint' => null,
    'error' => null,
])

<div class="space-y-2">
    <label @if ($for) for="{{ $for }}" @endif class="block text-sm font-medium text-ink">
        {{ $label }}
    </label>

    {{ $slot }}

    @if ($hint && ! $error)
        <p class="text-[13px] text-ink-muted">{{ $hint }}</p>
    @endif

    @if ($error)
        <p class="text-sm text-red-600">{{ $error }}</p>
    @endif
</div>
