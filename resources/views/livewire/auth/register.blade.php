<x-layouts.auth-layout>
    <x-slot name="title">Registrieren</x-slot>
    <x-slot name="description">Teile deine Erfahrungen mit Versicherungen.</x-slot>

    <x-slot name="form">
        @php($returnToWheel = request()->query('return_to') === '/gluecksrad')

        <form wire:submit.prevent="register" class="app-auth-form grid gap-4">
            @csrf

            @error('registration')
                <p class="app-auth-error" role="alert" tabindex="-1" data-auth-feedback>{{ $message }}</p>
            @enderror

            <div class="app-auth-field">
                <x-label for="email" value="E-Mail" />
                <x-input
                    id="email"
                    type="email"
                    wire:model="email"
                    autocomplete="username"
                    placeholder="name@beispiel.de"
                    required
                    :aria-invalid="$errors->has('email') ? 'true' : null"
                    :aria-describedby="$errors->has('email') ? 'register-email-error' : null"
                    class="mt-1 block w-full"
                />
                @error('email')
                    <p id="register-email-error" class="app-auth-error" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div class="app-auth-field">
                <x-label for="username" value="Benutzername" />
                <x-input
                    id="username"
                    type="text"
                    wire:model="username"
                    autocomplete="nickname"
                    required
                    :aria-invalid="$errors->has('username') ? 'true' : null"
                    :aria-describedby="$errors->has('username') ? 'register-username-error' : null"
                    class="mt-1 block w-full"
                />
                @error('username')
                    <p id="register-username-error" class="app-auth-error" role="alert">{{ $message }}</p>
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
                        autocomplete="new-password"
                        required
                        aria-describedby="register-password-hint{{ $errors->has('password') ? ' register-password-error' : '' }}"
                        @error('password') aria-invalid="true" @enderror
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

                <p id="register-password-hint" class="mt-1 text-xs leading-relaxed text-[var(--muted)]">
                    Mindestens 10 Zeichen, ein Großbuchstabe und ein Sonderzeichen.
                </p>
                @error('password')
                    <p id="register-password-error" class="app-auth-error" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div class="app-auth-field" x-data="{ show: false }">
                <x-label for="password_confirmation" value="Passwort bestätigen" />
                <div class="app-auth-password relative mt-1">
                    <input
                        type="password"
                        :type="show ? 'text' : 'password'"
                        id="password_confirmation"
                        wire:model="password_confirmation"
                        autocomplete="new-password"
                        required
                        @error('password_confirmation') aria-invalid="true" aria-describedby="register-confirmation-error" @enderror
                        class="app-control w-full pr-12"
                    >
                    <button
                        type="button"
                        @click="show = !show"
                        :aria-label="show ? 'Passwort-Bestätigung verbergen' : 'Passwort-Bestätigung anzeigen'"
                        :aria-pressed="String(show)"
                        aria-controls="password_confirmation"
                        class="absolute inset-y-0 right-0 grid w-11 place-items-center text-[var(--muted)] hover:text-[var(--ink)]"
                    >
                        <i class="fal" :class="show ? 'fa-eye-slash' : 'fa-eye'" aria-hidden="true"></i>
                    </button>
                </div>
                @error('password_confirmation')
                    <p id="register-confirmation-error" class="app-auth-error" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="terms" class="app-auth-choice flex cursor-pointer items-start gap-3 text-sm leading-relaxed text-[var(--ink)]">
                    <input
                        id="terms"
                        type="checkbox"
                        wire:model="terms"
                        required
                        @error('terms') aria-invalid="true" aria-describedby="register-terms-error" @enderror
                        class="mt-0.5 h-5 w-5 shrink-0 rounded border-[var(--line)] text-[var(--accent)] focus:ring-[var(--accent)]"
                    >
                    <span>
                        Mit der Erstellung eines Kontos stimme ich den
                        <a href="/termsandconditions" wire:navigate class="underline underline-offset-2">Allgemeinen Geschäftsbedingungen</a>
                        und der <a href="/privacypolicy" wire:navigate class="underline underline-offset-2">Datenschutzerklärung</a> zu.
                    </span>
                </label>

                @error('terms')
                    <p id="register-terms-error" class="app-auth-error" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div class="app-auth-actions">
                <button type="submit" wire:loading.attr="disabled" wire:target="register" class="app-button w-full justify-center">
                    <span wire:loading.remove wire:target="register">Registrieren</span>
                    <span wire:loading wire:target="register">Registrierung läuft …</span>
                </button>
            </div>
        </form>

        <div class="app-auth-other">
            @if ($socialProviders !== [])
                <div class="grid gap-2 sm:grid-cols-2" role="group" aria-label="Weitere Registrierungswege">
                    @foreach ($socialProviders as $provider)
                        <x-social-provider-button
                            :provider="$provider"
                            :href="route('social.redirect', ['provider' => $provider, 'return_to' => $returnToWheel ? '/gluecksrad' : '/dashboard'])"
                            intent="register"
                        />
                    @endforeach
                </div>
            @endif

            @error('social')
                <p class="app-auth-error" role="alert" tabindex="-1" data-auth-feedback>{{ $message }}</p>
            @enderror

            <p class="text-center text-sm text-[var(--muted)]">
                Du hast schon ein Konto?
                <a href="{{ route('login', $returnToWheel ? ['return_to' => '/gluecksrad'] : []) }}" wire:navigate class="font-semibold underline underline-offset-2">Einloggen</a>
            </p>
        </div>
    </x-slot>
</x-layouts.auth-layout>
