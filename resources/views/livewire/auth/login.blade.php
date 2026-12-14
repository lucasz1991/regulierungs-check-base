<x-layouts.auth-layout>
    <x-slot name="title">Anmelden</x-slot>
    <x-slot name="description">Greife auf deine Bewertungen zu.</x-slot>
    <x-slot name="aside">Deine Bewertungen im Überblick</x-slot>

    <x-slot name="form">
        @php($returnToWheel = request()->query('return_to') === '/gluecksrad')

        @if (session()->has('status'))
            <p class="app-auth-status" role="status" tabindex="-1" data-auth-feedback>{{ session('status') }}</p>
        @endif

        <form wire:submit.prevent="login" class="app-auth-form grid gap-4">
            @csrf

            @error('credentials')
                <p class="app-auth-error" role="alert" tabindex="-1" data-auth-feedback>{{ $message }}</p>
            @enderror

            <div class="app-auth-field">
                <x-label for="email" value="E-Mail" />
                <x-input
                    id="email"
                    type="email"
                    wire:model="email"
                    required
                    autocomplete="username"
                    placeholder="name@beispiel.de"
                    :aria-invalid="$errors->has('email') ? 'true' : null"
                    :aria-describedby="$errors->has('email') ? 'login-email-error' : null"
                    class="mt-1 block w-full"
                />
                @error('email')
                    <p id="login-email-error" class="app-auth-error" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div class="app-auth-field" x-data="{ show: false }">
                <x-label for="password" value="Passwort" />

                <div class="app-auth-password relative mt-1">
                    <input
                        type="password"
                        :type="show ? 'text' : 'password'"
                        id="password"
                        wire:model="password"
                        autocomplete="current-password"
                        required
                        @error('password') aria-invalid="true" aria-describedby="login-password-error" @enderror
                        class="app-control w-full pr-12"
                    >
                    <button
                        type="button"
                        @click="show = !show"
                        :aria-label="show ? 'Passwort verbergen' : 'Passwort anzeigen'"
                        :aria-pressed="String(show)"
                        aria-controls="password"
                        class="absolute inset-y-0 right-0 grid w-11 place-items-center text-[var(--muted)] hover:text-[var(--ink)]"
                    >
                        <i class="fal" :class="show ? 'fa-eye-slash' : 'fa-eye'" aria-hidden="true"></i>
                    </button>
                </div>

                @error('password')
                    <p id="login-password-error" class="app-auth-error" role="alert">{{ $message }}</p>
                @enderror

                @if (Route::has('password.request'))
                    <div class="mt-1 flex justify-end">
                        <a href="{{ route('password.request') }}" wire:navigate class="inline-flex min-h-8 items-center text-sm font-medium underline underline-offset-2">
                            Passwort vergessen?
                        </a>
                    </div>
                @endif
            </div>

            <label for="remember_me" class="app-auth-choice flex min-h-8 cursor-pointer items-center gap-3 text-sm text-[var(--ink)]">
                <input id="remember_me" type="checkbox" wire:model="remember" class="h-5 w-5 shrink-0 rounded border-[var(--line)] text-[var(--accent)] focus:ring-[var(--accent)]">
                <span>Angemeldet bleiben</span>
            </label>

            <div class="app-auth-actions">
                <button type="submit" wire:loading.attr="disabled" wire:target="login" class="app-button w-full justify-center">
                    <span wire:loading.remove wire:target="login">Einloggen</span>
                    <span wire:loading wire:target="login">Anmeldung läuft …</span>
                </button>
            </div>
        </form>

        <div class="app-auth-other">
            @error('social')
                <p class="app-auth-error" role="alert" tabindex="-1" data-auth-feedback>{{ $message }}</p>
            @enderror

            @if ($socialProviders !== [])
                <div class="grid gap-2 sm:grid-cols-2" role="group" aria-label="Weitere Anmeldewege">
                    @foreach ($socialProviders as $provider)
                        <x-social-provider-button
                            :provider="$provider"
                            :href="route('social.redirect', ['provider' => $provider, 'return_to' => $returnToWheel ? '/gluecksrad' : '/dashboard'])"
                            intent="login"
                        />
                    @endforeach
                </div>
            @endif

            <p class="text-center text-sm text-[var(--muted)]">
                Noch kein Konto?
                <a href="{{ route('register', $returnToWheel ? ['return_to' => '/gluecksrad'] : []) }}" wire:navigate class="font-semibold underline underline-offset-2">Registrieren</a>
            </p>
        </div>
    </x-slot>
</x-layouts.auth-layout>
