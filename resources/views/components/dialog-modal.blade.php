@props(['id' => null, 'maxWidth' => null])

<x-modal :id="$id" :maxWidth="$maxWidth" {{ $attributes }}>
    <div class="px-6 pb-4 pt-6">
        <div class="text-xl font-semibold text-ink">
            {{ $title }}
        </div>

        <div class="mt-4 text-[15px] leading-relaxed text-ink-muted">
            {{ $content }}
        </div>
    </div>

    <div class="flex flex-row justify-end flex-wrap gap-y-2 px-6 pb-6 pt-2 text-end">
        {{ $footer }}
    </div>
</x-modal>
