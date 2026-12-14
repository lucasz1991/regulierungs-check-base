<div class="app-page app-premium-page">
    @section('customPageHeader', 'true')

    <div class="app-shell">
        <div class="app-premium-grid">
            <section class="app-premium-intro" aria-labelledby="premium-heading">
                <h1 id="premium-heading" class="app-heading">Abonnements</h1>
                <p class="app-premium-status">In Vorbereitung</p>

                <div class="app-premium-scope">
                    <h2>Für professionelle Anwender</h2>
                    <p class="app-muted">Mit zunehmender Anzahl echter Bewertungen werden erweiterte Funktionen verfügbar:</p>
                    <ul>
                        <li>Vertiefte Auswertungen</li>
                        <li>Professionelle Filter</li>
                        <li>Branchenweite Vergleichsdaten</li>
                    </ul>
                </div>
            </section>

            <section class="app-premium-registration" aria-labelledby="premium-form-heading">
                <h2 id="premium-form-heading">Unverbindlich voranmelden</h2>
                <p class="app-muted">Lass dich benachrichtigen, sobald professionelle Abonnements verfügbar sind. Keine Verpflichtung, kein Spam.</p>

                <form
                    wire:submit="submit"
                    novalidate
                    x-data
                    x-on:premium-send-failed.window="requestAnimationFrame(() => ($el.querySelector('[aria-invalid=true]') ?? $refs.deliveryError)?.focus())"
                    aria-labelledby="premium-form-heading"
                    class="app-premium-form"
                >
                    <div role="status" aria-atomic="true">
                        <span class="sr-only" wire:loading wire:target="submit">Deine Voranmeldung wird gesendet.</span>
                        @if ($submitted)
                            <p wire:loading.remove wire:target="submit" class="app-premium-success">Vielen Dank für deine unverbindliche Voranmeldung – wir melden uns bald bei dir!</p>
                        @endif
                    </div>

                    @error('delivery')
                        <p x-ref="deliveryError" tabindex="-1" role="alert" class="app-premium-error app-premium-delivery-error">{{ $message }}</p>
                    @enderror

                    <div class="app-premium-field">
                        <label for="premium-email">E-Mail-Adresse</label>
                        <input
                            id="premium-email"
                            name="email"
                            type="email"
                            wire:model="email"
                            placeholder="name@firma.de"
                            autocomplete="email"
                            class="app-control"
                            required
                            aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}"
                            @error('email') aria-describedby="premium-email-error" @enderror
                        />
                        @error('email')
                            <p id="premium-email-error" class="app-premium-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="app-premium-field">
                        <label for="premium-role">Berufsgruppe <span>(optional)</span></label>
                        <select
                            id="premium-role"
                            name="role"
                            wire:model="role"
                            class="app-control"
                            aria-invalid="{{ $errors->has('role') ? 'true' : 'false' }}"
                            @error('role') aria-describedby="premium-role-error" @enderror
                        >
                            <option value="">Bitte auswählen</option>
                            <option value="Versicherungsmakler">Versicherungsmakler</option>
                            <option value="Anwalt / Kanzlei">Anwalt / Kanzlei</option>
                            <option value="Gutachter">Gutachter</option>
                            <option value="Unternehmen">Unternehmen</option>
                            <option value="Sonstiges">Sonstiges</option>
                        </select>
                        @error('role')
                            <p id="premium-role-error" class="app-premium-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <button type="submit" wire:loading.attr="disabled" wire:target="submit" class="app-button app-premium-submit">
                        <span wire:loading.remove wire:target="submit">Voranmelden</span>
                        <span wire:loading wire:target="submit">Wird gesendet …</span>
                    </button>
                </form>
            </section>
        </div>

        <div class="app-premium-details">
            <p class="app-muted">
                Regulierungs-CHECK befindet sich aktuell noch in der Aufbau- und Testphase.
                Professionelle Abonnements folgen, sobald eine solide Datenbasis vorhanden ist.
            </p>
            <div class="app-premium-detail-copy">
                <p class="app-muted">Versicherungsmakler, Anwälte und Gutachter erhalten später Zugriff auf spezialisierte Analyse- &amp; Sichtbarkeitsfunktionen.</p>
                <p class="app-muted">Wir bitten noch um etwas Geduld – jede abgegebene Bewertung hilft, diese Funktionen schneller freizuschalten.</p>
            </div>
            <div class="app-premium-links">
                <a href="/" class="app-button-secondary">Bewertung abgeben <span aria-hidden="true">↗</span></a>
                <a href="/insurances" class="app-button-secondary">Versicherungen ansehen <span aria-hidden="true">→</span></a>
            </div>
        </div>
    </div>
</div>
