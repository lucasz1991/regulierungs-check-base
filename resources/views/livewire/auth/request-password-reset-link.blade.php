<x-layouts.auth-layout>
    <x-slot name="title">Passwort vergessen</x-slot>
    <x-slot name="description">
        Gib deine E-Mail-Adresse ein, um einen Link anzufordern.
    </x-slot>

    <x-slot name="form">
        <form wire:submit.prevent="sendResetLink" class="app-auth-form grid gap-4">
            @csrf

            @if (session()->has('password-reset-link-error'))
                <div class="app-auth-notice app-auth-notice-error rounded-xl border border-[var(--auth-error)] bg-[var(--surface-soft)] p-3 text-sm" role="alert" tabindex="-1" data-auth-feedback>
                    {{ session('password-reset-link-error') }}
                </div>
            @endif

            <div class="app-auth-field">
                <x-label for="email" value="E-Mail" />
                <x-input
                    id="email"
                    name="email"
                    type="email"
                    wire:model="email"
                    autocomplete="username"
                    required
                    :aria-invalid="$errors->has('email') ? 'true' : null"
                    :aria-describedby="$errors->has('email') ? 'email-error' : null"
                    class="mt-1 block w-full"
                />
                @error('email')
                    <p id="email-error" class="app-auth-error mt-1 text-sm" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div class="app-auth-actions grid gap-3">
                <button type="submit" class="app-button w-full" wire:loading.attr="disabled" wire:target="sendResetLink">
                    <span wire:loading.remove wire:target="sendResetLink">Link anfordern</span>
                    <span wire:loading wire:target="sendResetLink">Link wird angefordert…</span>
                </button>

                <div role="status" aria-atomic="true">
                    @if (session()->has('password-reset-status'))
                        <div class="app-auth-status rounded-xl bg-[var(--surface-soft)] p-3 text-sm text-[var(--ink)]" tabindex="-1" data-auth-feedback>
                            {{ session('password-reset-status') }}
                        </div>
                    @endif
                </div>

                <p class="app-auth-other text-center text-sm">
                    <a href="{{ route('login') }}" wire:navigate class="underline">Zur Anmeldung</a>
                </p>
            </div>
        </form>
    </x-slot>
</x-layouts.auth-layout>
