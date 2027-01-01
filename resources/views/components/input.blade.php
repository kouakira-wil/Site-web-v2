@props(['disabled' => false])

<input {{ $disabled ? 'disabled' : '' }} {!! $attributes->merge(['class' => 'rounded-xl border-transparent bg-app-field px-4 py-3 text-[15px] focus:border-brand focus:bg-white focus:ring-0']) !!}>
