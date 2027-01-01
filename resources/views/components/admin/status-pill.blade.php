@props(['status'])

@php
    $map = [
        'published' => ['Publié', 'bg-lime/60 text-lime-ink'],
        'draft' => ['Brouillon', 'bg-amber-100 text-amber-800'],
        'new' => ['Nouveau', 'bg-brand text-white'],
        'read' => ['Lu', 'bg-ink/10 text-ink/70'],
        'replied' => ['Répondu', 'bg-lime/60 text-lime-ink'],
        'archived' => ['Archivé', 'bg-ink/5 text-ink/60'],
    ];

    [$label, $classes] = $map[$status] ?? [$status, 'bg-ink/10 text-ink/70'];
@endphp

<span class="inline-flex rounded-full px-2.5 py-1 text-xs font-medium {{ $classes }}">{{ $label }}</span>
