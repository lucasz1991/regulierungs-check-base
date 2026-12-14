<x-layouts.auth-layout>
    <x-slot name="title">Neues Passwort festlegen</x-slot>
    <x-slot name="description">
        Gib das neue Passwort ein und bestätige es.
    </x-slot>

    <x-slot name="form">
        <form wire:submit.prevent="resetPassword" class="app-auth-form grid gap-4">
            @csrf

            <div class="app-auth-field">
                <x-label for="email" value="E-Mail-Adresse" />
                <x-input
                    id="email"
                    name="email"
                    type="email"
                    autocomplete="username"
                    :value="$email ?? ''"
                    readonly
                    class="mt-1 block w-full"
                />
            </div>

            @foreach (['password' => 'Neues Passwort', 'password_confirmation' => 'Passwort bestätigen'] as $field => $label)
                @php
                    $hasHint = $field === 'password';
                    $invalid = $errors->has($field);
                    $visibilityLabel = $hasHint ? 'Neues Passwort' : 'Passwortbestätigung';
                    $descriptionIds = trim(($hasHint ? 'password-hint ' : '').($invalid ? "$field-error" : ''));
                @endphp

                <div class="app-auth-field" x-data="{ show: false }">
                    <x-label :for="$field" :value="$label" />

                    <div class="app-auth-password relative mt-1">
                        <input
                            id="{{ $field }}"
                            name="{{ $field }}"
                            type="password"
                            x-bind:type="show ? 'text' : 'password'"
                            wire:model="{{ $field }}"
                            autocomplete="new-password"
                            required
                            class="app-control w-full !pr-12"
                            @if ($descriptionIds !== '') aria-describedby="{{ $descriptionIds }}" @endif
                            @if ($invalid) aria-invalid="true" @endif
                        >
                        <button
                            type="button"
                            x-on:click="show = !show"
                            aria-controls="{{ $field }}"
                            aria-label="{{ $visibilityLabel }} anzeigen"
                            aria-pressed="false"
                            x-bind:aria-label="show ? @js($visibilityLabel . ' verbergen') : @js($visibilityLabel . ' anzeigen')"
                            x-bind:aria-pressed="String(show)"
                            class="absolute inset-y-0 right-0 grid w-11 place-items-center text-[var(--muted)] hover:text-[var(--ink)]"
                        >
                            <i class="fal" x-bind:class="show ? 'fa-eye-slash' : 'fa-eye'" aria-hidden="true"></i>
                        </button>
                    </div>

                    @if ($hasHint)
                        <p id="password-hint" class="app-auth-hint mt-1 text-xs leading-relaxed text-[var(--muted)]">Mindestens 10 Zeichen, ein Großbuchstabe und ein Sonderzeichen.</p>
                    @endif
                    @error($field)
                        <p id="{{ $field }}-error" class="app-auth-error mt-1 text-sm" role="alert">{{ $message }}</p>
                    @enderror
                </div>
            @endforeach

            <div class="app-auth-actions grid gap-3">
                <button type="submit" class="app-button w-full" wire:loading.attr="disabled" wire:target="resetPassword">
                    <span wire:loading.remove wire:target="resetPassword">Passwort speichern</span>
                    <span wire:loading wire:target="resetPassword">Passwort wird gespeichert…</span>
                </button>

                <p class="app-auth-other text-center text-sm">
                    <a href="{{ route('login') }}" wire:navigate class="underline">Zur Anmeldung</a>
                </p>
            </div>
        </form>
    </x-slot>
</x-layouts.auth-layout>
