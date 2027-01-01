<x-guest-layout>
    <x-authentication-card title="Connexion">
        <x-slot name="logo">
            <x-authentication-card-logo />
        </x-slot>

        <x-validation-errors class="mb-4" />

        @session('status')
            <div class="mb-4 font-medium text-sm text-lime-ink">
                {{ $value }}
            </div>
        @endsession

        <form method="POST" action="{{ route('login') }}">
            @csrf

            <div>
                <x-label for="email" value="{{ __('Email') }}" />
                <x-input id="email" class="mt-2 block w-full" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" />
            </div>

            <div class="mt-5">
                <x-label for="password" value="{{ __('Password') }}" />
                <x-input id="password" class="mt-2 block w-full" type="password" name="password" required autocomplete="current-password" />
            </div>

            <div class="mt-5 block">
                <label for="remember_me" class="flex items-center">
                    <x-checkbox id="remember_me" name="remember" />
                    <span class="ms-2 text-sm text-app-muted">{{ __('Remember me') }}</span>
                </label>
            </div>

            <div class="mt-8 space-y-5">
                <x-button class="w-full !py-3.5">
                    {{ __('Log in') }}
                </x-button>

                @if (Route::has('password.request'))
                    <a class="block text-center text-sm text-app-muted hover:text-ink rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-brand" href="{{ route('password.request') }}">
                        {{ __('Forgot your password?') }}
                    </a>
                @endif
            </div>
        </form>
    </x-authentication-card>
</x-guest-layout>
