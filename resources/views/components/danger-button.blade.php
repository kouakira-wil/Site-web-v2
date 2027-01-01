<button {{ $attributes->merge(['type' => 'button', 'class' => 'at-btn-base bg-red-600 text-white hover:bg-red-700']) }}>
    {{ $slot }}
</button>
