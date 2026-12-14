<div class="app-page app-contact-page">
    @section('customPageHeader', 'true')

    @php
        $contactFields = [
            'name' => ['Dein Name', 'text', 'Max Mustermann'],
            'email' => ['Deine E-Mail', 'email', 'name@beispiel.de'],
            'subject' => ['Betreff', 'text', 'Worum geht es?'],
        ];
    @endphp

    <div class="app-shell">
        <header class="mb-5 rounded-2xl bg-[var(--surface-soft)] px-4 py-4 lg:mb-8 lg:rounded-none lg:bg-transparent lg:p-0">
            <h1 class="app-heading">Kontakt</h1>
            <a href="{{ route('faqs') }}" class="mt-1 inline-flex min-h-11 items-center text-sm font-medium text-[var(--accent)] underline underline-offset-4 lg:hidden">
                Häufige Fragen
            </a>
        </header>

        <div class="grid items-start gap-6 lg:grid-cols-[minmax(0,1.55fr)_minmax(0,1fr)] lg:gap-10">
            <form
                wire:submit="send"
                novalidate
                x-data
                x-on:contact-send-failed.window="requestAnimationFrame(() => ($el.querySelector('[aria-invalid=true]') ?? $refs.sendError)?.focus())"
                aria-labelledby="contact-form-heading"
                class="min-w-0"
            >
                <h2 id="contact-form-heading" class="max-lg:sr-only lg:mb-4">Kontaktiere uns</h2>

                <div role="status" aria-atomic="true">
                    <span wire:loading wire:target="send" class="sr-only">Deine Nachricht wird gesendet.</span>
                    @if (session()->has('success'))
                        <p wire:loading.remove wire:target="send" class="mb-4 rounded-xl border border-[var(--line)] bg-[var(--surface-soft)] p-3 text-sm text-[var(--ink)]">
                            {{ session('success') }}
                        </p>
                    @endif
                </div>

                @if (session()->has('error'))
                    <p x-ref="sendError" tabindex="-1" role="alert" class="app-contact-send-error mb-4 rounded-xl border p-3 text-sm">
                        {{ session('error') }}
                    </p>
                @endif

                <div class="grid gap-x-4 gap-y-4 md:grid-cols-2">
                    @foreach ($contactFields as $field => [$label, $type, $placeholder])
                        <div @class(['min-w-0', 'md:col-span-2' => $field === 'subject'])>
                            <x-label :for="$field" :value="$label" class="font-semibold" />
                            <x-input
                                wire:model="{{ $field }}"
                                :id="$field"
                                :name="$field"
                                :type="$type"
                                :placeholder="$placeholder"
                                :autocomplete="$field === 'subject' ? null : $field"
                                required
                                aria-invalid="{{ $errors->has($field) ? 'true' : 'false' }}"
                                :aria-describedby="$errors->has($field) ? 'contact-' . $field . '-error' : null"
                                class="mt-1.5 block"
                            />
                            @error($field)
                                <p id="contact-{{ $field }}-error" class="app-contact-field-error mt-1.5 text-sm">{{ $message }}</p>
                            @enderror
                        </div>
                    @endforeach

                    <div class="min-w-0 md:col-span-2">
                        <x-label for="message" value="Deine Nachricht" class="font-semibold" />
                        <textarea
                            wire:model="message"
                            id="message"
                            name="message"
                            rows="4"
                            required
                            aria-invalid="{{ $errors->has('message') ? 'true' : 'false' }}"
                            @if ($errors->has('message')) aria-describedby="contact-message-error" @endif
                            class="app-control mt-1.5 block"
                            placeholder="Schreibe deine Nachricht hier …"
                        ></textarea>
                        @error('message')
                            <p id="contact-message-error" class="app-contact-field-error mt-1.5 text-sm">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <button type="submit" wire:loading.attr="disabled" wire:target="send" class="app-button mt-5 w-full !rounded-xl md:w-auto">
                    <span wire:loading.remove wire:target="send">Nachricht senden</span>
                    <span wire:loading wire:target="send">Wird gesendet …</span>
                </button>
            </form>

            <aside aria-labelledby="contact-support-heading" class="min-w-0 border-t border-[var(--line)] pt-4 lg:self-stretch lg:rounded-2xl lg:border lg:bg-[var(--surface-soft)] lg:p-7">
                <h2 id="contact-support-heading" class="max-lg:sr-only lg:mb-4">Support &amp; Kontakt</h2>
                <ul role="list" class="space-y-1">
                    <li>
                        <a href="mailto:info@regulierungs-check.de" class="inline-flex min-h-11 max-w-full items-center gap-3 text-sm font-medium text-[var(--accent)] underline underline-offset-4">
                            <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                                <rect x="3" y="5" width="18" height="14" rx="2" />
                                <path stroke-linejoin="round" d="m3 6 9 7 9-7" />
                            </svg>
                            <span class="lg:hidden">Per E-Mail schreiben</span>
                            <span class="hidden break-words lg:inline">info@regulierungs-check.de</span>
                        </a>
                    </li>
                    <li class="hidden lg:block">
                        <a href="{{ route('faqs') }}" class="inline-flex min-h-11 items-center gap-3 text-sm font-medium text-[var(--accent)] underline underline-offset-4">
                            <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                                <circle cx="12" cy="12" r="9" />
                                <path stroke-linecap="round" d="M9.8 9.2a2.25 2.25 0 1 1 3.75 1.68c-.9.78-1.55 1.36-1.55 2.62m0 2.6h.01" />
                            </svg>
                            Häufige Fragen
                        </a>
                    </li>
                    <li>
                        <a href="https://www.instagram.com/regulierungs_check?igsh=MWV2MWI5NTk0NWtscQ%3D%3D&amp;utm_source=qr" target="_blank" rel="noopener noreferrer"
                            class="inline-flex min-h-11 items-center gap-3 text-sm font-medium text-[var(--accent)] underline underline-offset-4">
                            <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                                <rect x="3" y="3" width="18" height="18" rx="5" />
                                <circle cx="12" cy="12" r="4" />
                                <circle cx="17.5" cy="6.5" r=".75" fill="currentColor" stroke="none" />
                            </svg>
                            Folge uns auf Instagram
                        </a>
                    </li>
                </ul>
            </aside>
        </div>

        <div class="mt-8 max-w-3xl space-y-3 border-t border-[var(--line)] pt-5 text-sm text-[var(--muted)] lg:mt-10">
            <p>
                Vielen Dank für dein Interesse an Regulierungs-CHECK! Wenn du Fragen zur Bewertung von Versicherungen hast,
                Unterstützung bei der Nutzung unserer Analysetools benötigst oder weitere Informationen rund um Versicherungsvergleiche
                wünschst, stehen wir dir gerne zur Verfügung.
            </p>
            <p>Egal, ob du Fragen, Vorschläge oder Wünsche hast – wir sind für dich da. Schreib uns einfach!</p>
        </div>
    </div>
</div>
