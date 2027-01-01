<button {{ $attributes->merge(['type' => 'button', 'class' => 'at-btn-base border border-app-line bg-white text-ink hover:border-brand hover:text-brand']) }}>
    {{ $slot }}
</button>
