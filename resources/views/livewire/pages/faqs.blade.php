<div class="app-page app-faq-page" wire:loading.class="cursor-wait" x-data="{
    resetSearch() {
        this.$refs.search.focus();
        this.$wire.$set('search', '');
    }
}">
    @section('customPageHeader', 'true')

    <div class="app-shell">
        <div class="mx-auto max-w-3xl">
            <header class="app-faq-intro">
                <h1 class="app-page-title">Häufige Fragen</h1>
                <div class="app-faq-search flex items-center gap-3 rounded-xl border border-[var(--line)] bg-[var(--surface)] p-2 pl-4">
                    <svg class="h-5 w-5 shrink-0 text-[var(--accent)]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5" /><path stroke-linecap="round" d="m15.5 15.5 4.5 4.5" /></svg>
                    <input type="search" x-ref="search" wire:model.live.debounce.250ms="search" aria-label="Fragen und Antworten durchsuchen" aria-controls="faq-results" placeholder="Frage oder Stichwort …" class="min-h-11 min-w-0 flex-1 border-0 bg-transparent p-0 text-base text-[var(--ink)] shadow-none placeholder:text-[var(--muted)] focus:ring-0" />
                    <button type="button" x-on:click="resetSearch()" x-show="$wire.search.length > 0" x-cloak class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full text-[var(--muted)] hover:bg-[var(--surface-soft)] hover:text-[var(--ink)]" aria-label="Suche löschen" title="Suche löschen">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path stroke-linecap="round" d="m6 6 12 12M18 6 6 18" /></svg>
                    </button>
                </div>
            </header>

            <p class="sr-only" role="status" aria-atomic="true">{{ trans_choice('{0} Keine passenden Fragen gefunden.|{1} Eine Frage gefunden.|[2,*] :count Fragen gefunden.', $faqs->count()) }}</p>

            <div id="faq-results">
                @forelse ($faqs as $faq)
                    <section wire:key="faq-{{ $faq->id }}" x-data="{ open: false }" x-on:click.outside="open = false" :class="{ 'is-open': open }" class="app-faq-item">
                        <h2 class="!m-0 !text-base !tracking-normal !leading-snug">
                            <button type="button" x-on:click="open = !open" :aria-expanded="String(open)" aria-controls="faq-answer-{{ $faq->id }}" class="app-faq-question flex min-h-14 w-full items-center gap-4 rounded-xl px-4 py-4 text-left font-semibold text-[var(--ink)] sm:px-6">
                                <span class="flex-1 break-words !text-[var(--ink)]">{{ $faq->key }}</span>
                                <svg class="h-5 w-5 shrink-0 text-[var(--accent)] transition-transform duration-200 motion-reduce:transition-none" :class="{ 'rotate-180': open }" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6" /></svg>
                            </button>
                        </h2>
                        <div id="faq-answer-{{ $faq->id }}" x-show="open" x-cloak>
                            <div class="app-prose app-faq-answer px-4 pb-5 sm:px-6">{!! $faq->value !!}</div>
                        </div>
                    </section>
                @empty
                    <div class="rounded-xl bg-[var(--surface-soft)] px-4 py-5 sm:px-6">
                        <p class="font-semibold text-[var(--ink)]">Keine passenden Fragen gefunden.</p>
                        <div class="mt-3 flex flex-wrap items-center gap-x-5 gap-y-2">
                            @if (filled($search))
                                <button type="button" x-on:click="resetSearch()" class="app-button-secondary">Suche zurücksetzen</button>
                            @endif
                            <a class="app-faq-contact inline-flex min-h-11 items-center" href="{{ route('contact') }}">Weitere Frage stellen</a>
                        </div>
                    </div>
                @endforelse
            </div>

            @if ($faqs->isNotEmpty())
                <a class="app-faq-contact mt-4 inline-flex min-h-11 items-center px-4 sm:px-6" href="{{ route('contact') }}">Weitere Frage stellen</a>
            @endif
        </div>
    </div>
</div>
