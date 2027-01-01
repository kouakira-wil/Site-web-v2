<button {{ $attributes->merge(['type' => 'submit', 'class' => 'at-btn-base bg-brand text-white hover:bg-brand-dark']) }}>
    {{ $slot }}
</button>
