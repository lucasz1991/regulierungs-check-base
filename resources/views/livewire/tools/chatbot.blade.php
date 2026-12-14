<div class="chat-container" @if($status) x-data="milanChat($wire)" @endif>
    @if($status)
        <div class="rc-chat">
            <button
                type="button"
                x-ref="launcher"
                @click="showChat = true"
                class="rc-chat-launcher"
                aria-label="Chat mit {{ $assistantName }} öffnen"
                aria-haspopup="dialog"
                aria-controls="rc-chat-dialog"
                :aria-expanded="String(Boolean(showChat))"
            >
                <span class="rc-chat-launcher-mark" aria-hidden="true">
                    <img class="rc-chat-avatar-light" src="{{ asset('site-images/milan-avatar.svg') }}" width="40" height="40" alt="">
                    <img class="rc-chat-avatar-dark" src="{{ asset('site-images/milan-avatar-dunkel.svg') }}" width="40" height="40" alt="">
                </span>
                <span>{{ $assistantName }} fragen</span>
            </button>

            <dialog
                wire:ignore.self
                id="rc-chat-dialog"
                x-ref="panel"
                @cancel.prevent="showChat = false"
                @click.self="closeBackdrop($event)"
                @keydown.tab="wrapFocus($event)"
                class="rc-chat-panel"
                :class="{ 'is-open': showChat }"
                aria-labelledby="rc-chat-title"
                aria-modal="true"
            >
                <header class="rc-chat-header">
                    <span class="rc-chat-header-mark" aria-hidden="true">
                        <img class="rc-chat-avatar-light" src="{{ asset('site-images/milan-avatar.svg') }}" width="42" height="42" alt="">
                        <img class="rc-chat-avatar-dark" src="{{ asset('site-images/milan-avatar-dunkel.svg') }}" width="42" height="42" alt="">
                    </span>
                    <div class="rc-chat-identity">
                        <h2 class="rc-chat-title" id="rc-chat-title" x-ref="title" tabindex="-1" autofocus>{{ $assistantName }}</h2>
                        <p>KI-Assistent für Regulierungs-CHECK</p>
                    </div>
                    <div class="rc-chat-header-actions">
                        <button
                            type="button"
                            @click="clearConversation()"
                            :disabled="Boolean(pending) || clearing || (!history.length && !failure)"
                            class="rc-chat-icon-button"
                            title="Chat leeren"
                            aria-label="Chat leeren"
                        ><i class="fal fa-trash-alt" aria-hidden="true"></i></button>
                        <button
                            type="button"
                            @click="showChat = false"
                            class="rc-chat-icon-button rc-chat-close"
                            title="Schließen"
                            aria-label="Schließen"
                        ><i class="fal fa-times" aria-hidden="true"></i></button>
                    </div>
                </header>

                <div class="rc-chat-messages" x-ref="messages" @scroll.passive="trackScroll()" tabindex="0" aria-label="Chatverlauf">
                    <section class="rc-chat-welcome" x-show="!history.length && !pending && !failure">
                        <div class="rc-chat-welcome-art" aria-hidden="true">
                            <img src="{{ asset('site-images/milan-laptop.webp') }}" width="176" height="176" alt="" decoding="async">
                        </div>
                        <h3>Wie kann ich dir helfen?</h3>
                        <p>Tippe auf eine Frage, um sie direkt zu senden.</p>
                        <div class="rc-chat-suggestions">
                            <button type="button" @click="sendQuestion('Wie funktioniert Regulierungs-CHECK?')" :disabled="clearing" class="rc-chat-chip">
                                <i class="fal fa-question-circle" aria-hidden="true"></i>
                                <span>Wie funktioniert Regulierungs-CHECK?</span>
                                <i class="fal fa-arrow-right" aria-hidden="true"></i>
                            </button>
                            <button type="button" @click="sendQuestion('Sind meine Daten anonym?')" :disabled="clearing" class="rc-chat-chip">
                                <i class="fal fa-user-shield" aria-hidden="true"></i>
                                <span>Sind meine Daten anonym?</span>
                                <i class="fal fa-arrow-right" aria-hidden="true"></i>
                            </button>
                        </div>
                    </section>

                    <div class="rc-chat-history" role="log" aria-label="Nachrichten" aria-relevant="additions text">
                        <template x-for="(message, index) in history" :key="index">
                            <div class="rc-chat-message" :class="message.role === 'user' ? 'is-user' : 'is-assistant'">
                                <span class="rc-chat-bubble-label" x-text="message.role === 'user' ? 'Du' : $refs.title.textContent.trim()"></span>
                                <div class="rc-chat-bubble" x-text="message.content"></div>
                            </div>
                        </template>
                    </div>

                    <div class="rc-chat-message is-user" x-show="optimisticQuestion" :aria-hidden="pending ? 'true' : null">
                        <span class="rc-chat-bubble-label">Du</span>
                        <div class="rc-chat-bubble" x-text="optimisticQuestion"></div>
                    </div>

                    <div class="rc-chat-status" role="status" x-show="pending || clearing">
                        <span class="rc-chat-dots" aria-hidden="true"><span></span><span></span><span></span></span>
                        <span x-text="clearing ? 'Chat wird geleert …' : 'Antwort wird vorbereitet …'"></span>
                    </div>
                </div>

                <footer class="rc-chat-footer">
                    <div class="rc-chat-error" x-show="failure || clearFailed">
                        <i class="fal fa-exclamation-circle" aria-hidden="true"></i>
                        <p role="status" x-text="clearFailed
                            ? 'Das Leeren wurde nicht bestätigt.'
                            : failure?.kind === 'provider'
                                ? 'Milan konnte gerade nicht antworten.'
                                : failure?.kind === 'stale'
                                    ? 'Bitte gib die Frage erneut ein, um sie zu senden.'
                                    : 'Senden nicht bestätigt. Deine Frage ist im Chat sichtbar.'"></p>
                        <button type="button" x-show="!clearFailed && failure?.kind !== 'stale'" @click="retryQuestion()" class="rc-chat-retry">Erneut versuchen</button>
                    </div>
                    <form class="rc-chat-composer" @submit.prevent="sendDraft()">
                        <label for="rc-chat-input" class="sr-only">Frage an {{ $assistantName }}</label>
                        <textarea
                            id="rc-chat-input"
                            x-ref="input"
                            x-model="draft"
                            @keydown.enter="onInputEnter($event)"
                            class="rc-chat-input"
                            rows="1"
                            maxlength="1200"
                            placeholder="Frage stellen …"
                            aria-describedby="rc-chat-privacy"
                        ></textarea>
                        <button type="submit" :disabled="!draft.trim() || Boolean(pending) || clearing" class="rc-chat-send">
                            Senden <i class="fal fa-paper-plane" aria-hidden="true"></i>
                        </button>
                    </form>
                    <p class="rc-chat-privacy" id="rc-chat-privacy"><i class="fal fa-lock" aria-hidden="true"></i> Bitte keine persönlichen Daten eingeben.</p>
                </footer>
            </dialog>
        </div>
    @endif
</div>
